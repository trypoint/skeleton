<?php

declare(strict_types=1);

use App\Database\Schema\Blueprint;
use App\Database\Schema\Schema;

return static function (Schema $schema): void {
    $schema->create('rate_limits', static function (Blueprint $table): void {
        $table->text('bucket');
        $table->integer('window');
        $table->integer('hits');
        $table->primary('bucket');
    });

    $schema->create('users', static function (Blueprint $table): void {
        $table->text('id');
        $table->text('email');
        $table->text('password');
        $table->integer('verified', 0);
        $table->integer('active', 1);
        $table->integer('session_version', 0);
        $table->primary('id');
        $table->unique('email');
    });

    $schema->create('recovery_tokens', static function (Blueprint $table): void {
        $table->text('digest');
        $table->text('user_id');
        $table->text('purpose');
        $table->integer('expires');
        $table->primary('digest');
        $table->cascadingForeign('user_id', 'users', 'id');
        $table->index('recovery_lookup', ['user_id', 'purpose']);
    });
};
