<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal;

use Doctrine\DBAL\Driver\AbstractSQLServerDriver;
use Doctrine\DBAL\Driver\Connection;
use Doctrine\DBAL\Driver\PDO\SQLSrv\Connection as SQLSrvConnection;
use SensitiveParameter;

/** @internal DBAL driver over the PDO of a Laravel connection. */
final class SQLServerDriver extends AbstractSQLServerDriver
{
    public function connect(#[SensitiveParameter] array $params): Connection
    {
        return new SQLSrvConnection(LaravelPdo::connection($params));
    }
}
