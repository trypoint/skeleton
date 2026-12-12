<?php

declare(strict_types=1);

use App\Database\Schema\Blueprint;
use App\Database\Schema\Schema;

return static function (Schema $schema): void {
    $schema->create('recovery_tokens', static function (Blueprint $table): void {
        $table->char('digest', 64);
        $table->char('user_id', 32);
        $table->string('purpose', 32);
        $table->bigInteger('expires');
        $table->primary('digest');
        $table->cascadingForeign('user_id', 'users', 'id');
        $table->index('recovery_lookup', ['user_id', 'purpose']);
    });
};
