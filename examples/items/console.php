<?php

declare(strict_types=1);

use App\Config;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';

try {
    $config = Config::load($root);
    if (!$config->itemsExample()) {
        fwrite(STDERR, 'Enable API_ITEMS_EXAMPLE and run composer setup first.' . PHP_EOL);
        exit(Command::FAILURE);
    }

    $app = new Application('Point Skeleton Items Example');
    $app->setCatchExceptions(false);
    (require __DIR__ . '/commands.php')($app, $config);
    exit($app->run());
} catch (Throwable) {
    fwrite(STDERR, 'Command failed. Check the example configuration and run composer setup.' . PHP_EOL);
    exit(Command::FAILURE);
}
