<?php

declare(strict_types=1);

return static function (string $fallback): string {
    $root = realpath(getenv('POINT_APP_ROOT') ?: $fallback);
    $public = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($root === false || $public === false) {
        throw new RuntimeException('Application and document roots must be configured.');
    }
    $normalize = static function (string $path): string {
        $path = rtrim(str_replace('\\', '/', $path), '/') . '/';
        return PHP_OS_FAMILY === 'Windows' ? strtolower($path) : $path;
    };
    if (str_starts_with($normalize($root), $normalize($public))) {
        throw new RuntimeException('Application files must be outside the document root.');
    }
    $storage = realpath($root . '/storage');
    if ($storage !== false && str_starts_with($normalize($storage), $normalize($public))) {
        throw new RuntimeException('Storage must be outside the document root.');
    }
    return $root;
};
