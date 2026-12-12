<?php

declare(strict_types=1);

use App\Database\Schema\Blueprint;
use App\Database\Schema\Schema;

return static function (Schema $schema): void {
    $schema->create('users', static function (Blueprint $table): void {
        $table->char('id', 32);
        $table->string('email', 254);
        $table->string('password', 255);
        $table->integer('verified', 0);
        $table->integer('active', 1);
        $table->integer('session_version', 0);
        $table->primary('id');
        $table->unique('email');
    });
};
