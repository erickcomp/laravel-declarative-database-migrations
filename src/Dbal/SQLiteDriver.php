<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal;

use Doctrine\DBAL\Driver\AbstractSQLiteDriver;
use Doctrine\DBAL\Driver\Connection;
use SensitiveParameter;

/** @internal DBAL driver over the PDO of a Laravel connection. */
final class SQLiteDriver extends AbstractSQLiteDriver
{
    public function connect(#[SensitiveParameter] array $params): Connection
    {
        return LaravelPdo::connection($params);
    }
}
