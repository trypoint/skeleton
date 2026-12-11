<?php

declare(strict_types=1);

$path = $argv[1] ?? '';
$archive = new ZipArchive();
if ($archive->open($path, ZipArchive::CHECKCONS) !== true) {
    throw new RuntimeException('Unable to open distribution.');
}
$raw = $archive->getFromName('MANIFEST.json');
$manifest = json_decode($raw === false ? '' : $raw, true, flags: JSON_THROW_ON_ERROR);
$metadataFiles = isset($manifest['DEPENDENCIES.json']) ? 1 : 2;
if (count($manifest) + $metadataFiles !== $archive->numFiles || $archive->getFromName('DEPENDENCIES.json') === false) {
    throw new RuntimeException('Manifest does not match archive size.');
}
foreach ($manifest as $file => $digest) {
    if (preg_match('~(?:^|/)(?:\.\.|\.git|\.env(?!\.example$)(?:\.[^/]+)?|installer-authorization)(?:/|$)|^/|^[A-Za-z]:|^storage/|\.(?:sqlite3?|log|tmp|key|pfx)$~', $file) || str_contains($file, '\\')) {
        throw new RuntimeException('Unsafe archive path.');
    }
    $contents = $archive->getFromName($file);
    if ($contents === false || !hash_equals($digest, hash('sha256', $contents))) {
        throw new RuntimeException('Manifest mismatch.');
    }
}
$archive->close();
echo basename($path) . ' verified (' . count($manifest) . ' files).' . PHP_EOL;
