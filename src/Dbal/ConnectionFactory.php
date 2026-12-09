<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Illuminate\Database\ConnectionResolverInterface;
use InvalidArgumentException;

/**
 * Doctrine DBAL connections that reuse the PDO of Laravel's connections.
 */
final class ConnectionFactory
{
    /** @var array<string, Connection> */
    private array $connections = [];

    public function __construct(private readonly ConnectionResolverInterface $resolver)
    {
    }

    public function make(?string $name = null): Connection
    {
        $laravel = $this->resolver->connection($name);
        $key     = $laravel->getName() ?? 'default';

        if (isset($this->connections[$key])) {
            return $this->connections[$key];
        }

        $driverClass = match ($laravel->getDriverName()) {
            'mysql', 'mariadb' => MySQLDriver::class,
            'pgsql'            => PostgreSQLDriver::class,
            'sqlite'           => SQLiteDriver::class,
            'sqlsrv'           => SQLServerDriver::class,
            default            => throw new InvalidArgumentException(sprintf(
                'Connection "%s" uses driver "%s", which is not supported.',
                $key,
                $laravel->getDriverName(),
            )),
        };

        /** @phpstan-ignore argument.type */
        return $this->connections[$key] = DriverManager::getConnection([
            'driverClass'     => $driverClass,
            LaravelPdo::PARAM => $laravel->getPdo(),
        ]);
    }
}
