<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$dist = $argv[4] ?? $root . '/dist';
if (!is_dir($dist)) {
    mkdir($dist, 0700);
}
$vendor = $argv[1] ?? '';
if (!is_file($vendor . '/autoload.php')) {
    throw new RuntimeException('Pass the production vendor directory from a clean Composer install.');
}
$composer = json_decode(file_get_contents($root . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
if (isset($composer['repositories']) || isset($composer['require']['trypoint/installer'])) {
    throw new RuntimeException('Standard Composer metadata must be portable and independent of the installer.');
}
$lock = json_decode(file_get_contents($root . '/composer.lock'), true, flags: JSON_THROW_ON_ERROR);
$inventory = array_map(static fn (array $package): array => [
    'name' => $package['name'],
    'version' => $package['version'],
    'license' => $package['license'] ?? [],
    'source' => $package['source'] ?? null,
], $lock['packages']);
$installed = json_decode(file_get_contents($vendor . '/composer/installed.json'), true, flags: JSON_THROW_ON_ERROR);
if (
    $installed['dev']
    || array_column($inventory, 'version', 'name') !== array_column($installed['packages'], 'version', 'name')
    || in_array('trypoint/installer', array_column($inventory, 'name'), true)
) {
    throw new RuntimeException('Vendor directory must match the production lock.');
}

$optional = null;
if (isset($argv[2])) {
    $expected = $argv[3] ?? '';
    if (!preg_match('/\A[a-f0-9]{64}\z/', $expected) || hash_file('sha256', $argv[2]) !== $expected) {
        throw new RuntimeException('Pass the approved Point Installer source archive and SHA-256.');
    }
    $optional = new ZipArchive();
    if ($optional->open($argv[2], ZipArchive::RDONLY) !== true) {
        throw new RuntimeException('Unable to read the optional installer archive.');
    }
    $package = json_decode((string) $optional->getFromName('composer.json'), true, flags: JSON_THROW_ON_ERROR);
    $installerVersion = $package['version'] ?? null;
    if ($installerVersion === null) {
        $changelog = (string) $optional->getFromName('CHANGELOG.md');
        preg_match('/^##\s+\[?v?(\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?)\]?(?:\s|$)/m', $changelog, $release);
        $installerVersion = $release[1] ?? null;
    }
    if (!is_string($installerVersion) || !preg_match('/\Av?\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?\z/', $installerVersion)) {
        throw new RuntimeException('Cannot determine the installer release version.');
    }
    $dotenv = array_column($inventory, 'version', 'name')['vlucas/phpdotenv'] ?? '';
    if (
        ($package['name'] ?? '') !== 'trypoint/installer'
        || ($package['require'] ?? []) !== ['php' => '>=8.4.27', 'vlucas/phpdotenv' => '^5.6.3']
        || version_compare(ltrim($dotenv, 'v'), '5.6.3', '<')
        || version_compare(ltrim($dotenv, 'v'), '6.0.0', '>=')
    ) {
        throw new RuntimeException('Optional installer metadata is incompatible.');
    }
}

$endpoint = $root . '/deploy/hosting/' . ($optional === null ? 'bearer.php' : 'browser.php');
if (!is_file($endpoint)) {
    throw new RuntimeException('Build the hosting archive from a Git checkout with the hosting entry points.');
}

$files = [
    '.editorconfig', '.env.example', '.gitattributes', '.gitignore', 'AGENTS.md',
    'CHANGELOG.md', 'CONTRIBUTING.md', 'LICENSE', 'README.md', 'SECURITY.md',
    'composer.json', 'composer.lock', 'phpstan.neon', 'phpunit.xml', 'deploy/nginx.conf.example',
];
$runtime = ['bin', 'config', 'database', 'docs', 'examples', 'lang', 'public', 'routes', 'src', 'templates'];
$checksums = [];
foreach (['source', 'hosting'] as $format) {
    $name = 'point-skeleton-' . $format . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($dist . '/' . $name, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        throw new RuntimeException('Unable to open archive.');
    }
    $manifest = [];
    foreach ($files as $file) {
        $zip->addFile($root . '/' . $file, $file);
        $manifest[$file] = hash_file('sha256', $root . '/' . $file);
    }
    $directories = $format === 'source' ? [...$runtime, 'tests', 'tools', '.github'] : $runtime;
    foreach ($directories as $directory) {
        addTree($zip, $root . '/' . $directory, $directory, $manifest);
    }
    $profileInventory = $inventory;
    if ($format === 'hosting') {
        addTree($zip, $vendor, 'vendor', $manifest);
        if (!$zip->addFile($endpoint, 'public/install.php')) {
            throw new RuntimeException('Unable to bundle the hosting entry point.');
        }
        $manifest['public/install.php'] = hash_file('sha256', $endpoint);
        if ($optional !== null) {
            addInstaller($zip, $optional, $manifest);
            $profileInventory[] = [
                'name' => 'trypoint/installer',
                'version' => $installerVersion,
                'license' => ['MIT'],
                'source-archive-sha256' => $expected,
            ];
        }
    }
    $dependencies = json_encode($profileInventory, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    $zip->addFromString('DEPENDENCIES.json', $dependencies);
    $manifest['DEPENDENCIES.json'] = hash('sha256', $dependencies);
    ksort($manifest);
    $zip->addFromString('MANIFEST.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
    if (!$zip->close()) {
        throw new RuntimeException('Unable to write archive.');
    }
    $checksums[] = hash_file('sha256', $dist . '/' . $name) . '  ' . $name;
}
file_put_contents($dist . '/SHA256SUMS', implode(PHP_EOL, $checksums) . PHP_EOL);

/** @param array<string, string> $manifest */
function addTree(ZipArchive $zip, string $directory, string $prefix, array &$manifest): void
{
    $tree = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    foreach ($tree as $file) {
        if ($file->isLink() || !$file->isFile()) {
            continue;
        }
        $path = $file->getPathname();
        $relative = str_replace('\\', '/', substr($path, strlen($directory) + 1));
        if (preg_match('~(?:^|/)(?:\.git|\.env(?:\.[^/]+)?|installer-authorization)(?:/|$)|\.(?:sqlite3?|log|tmp|key|pfx)$~i', $relative)) {
            continue;
        }
        $name = $prefix . '/' . $relative;
        $zip->addFile($path, $name);
        $manifest[$name] = hash_file('sha256', $path);
    }
}

/** @param array<string, string> $manifest */
function addInstaller(ZipArchive $zip, ZipArchive $source, array &$manifest): void
{
    $entries = ['LICENSE'];
    for ($index = 0; $index < $source->numFiles; $index++) {
        $name = $source->getNameIndex($index);
        if (is_string($name) && preg_match('~\Asrc/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.php\z~', $name)) {
            $entries[] = $name;
        }
    }
    if (!in_array('src/Installer.php', $entries, true)) {
        throw new RuntimeException('Optional installer classes are missing.');
    }
    foreach ($entries as $entry) {
        $contents = $source->getFromName($entry);
        $name = 'optional/point-installer/' . $entry;
        if ($contents === false || !$zip->addFromString($name, $contents)) {
            throw new RuntimeException('Unable to bundle the optional installer.');
        }
        $manifest[$name] = hash('sha256', $contents);
    }
}
