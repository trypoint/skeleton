<?php

declare(strict_types=1);

use App\Database\Schema\Blueprint;
use App\Database\Schema\Schema;

return static function (Schema $schema): void {
    $schema->create('rate_limits', static function (Blueprint $table): void {
        $table->char('bucket', 64);
        $table->bigInteger('window');
        $table->integer('hits');
        $table->primary('bucket');
        $table->index('rate_limit_window', ['window']);
    });
};
