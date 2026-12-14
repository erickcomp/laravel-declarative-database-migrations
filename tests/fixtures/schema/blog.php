<?php

use ErickComp\DeclarativeDatabaseMigrations\Definition\Database;
use ErickComp\DeclarativeDatabaseMigrations\Definition\Table;

return static function (Database $s): void {
    $s->table('users', function (Table $t) {
        $t->id();
        $t->string('email', 190)->unique();
        $t->string('name', 120);
        $t->timestamps();
    });

    $s->splitTable('log', 'log_{year}', function (Table $t) {
        $t->id();
        $t->string('level', 10);
        $t->text('message');
        $t->dateTime('created_at');
    })->ensureAhead(1);
};
