<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal;

use Doctrine\DBAL\Driver\AbstractPostgreSQLDriver;
use Doctrine\DBAL\Driver\Connection;
use SensitiveParameter;

/** @internal DBAL driver over the PDO of a Laravel connection. */
final class PostgreSQLDriver extends AbstractPostgreSQLDriver
{
    public function connect(#[SensitiveParameter] array $params): Connection
    {
        return LaravelPdo::connection($params);
    }
}
