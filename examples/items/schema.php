<?php

declare(strict_types=1);

use App\Database\Schema\Blueprint;
use App\Database\Schema\Schema;

return static function (Schema $schema, bool $mysql): void {
    $schema->create('items', static function (Blueprint $table) use ($mysql): void {
        $table->id();
        $table->string('owner', 64);
        $table->string('name', 120);
        if (!$mysql) {
            $table->lengthBetween('name', 1, 120);
        }
        $table->index('items_owner', ['owner', 'id']);
    }, ifMissing: true);

    $schema->create('api_tokens', static function (Blueprint $table): void {
        $table->char('digest', 64);
        $table->string('owner', 64);
        $table->enum('scope', ['read', 'write']);
        $table->bigInteger('expires');
        $table->primary('digest');
    }, ifMissing: true);
};
