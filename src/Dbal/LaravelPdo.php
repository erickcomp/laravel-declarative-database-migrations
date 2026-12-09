<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal;

use Doctrine\DBAL\Driver\PDO\Connection as PDOConnection;
use LogicException;
use PDO;

/**
 * Shares Laravel's PDO with Doctrine DBAL, so both see the same connection
 * (same transaction, same in-memory SQLite database).
 *
 * @internal
 */
final class LaravelPdo
{
    public const string PARAM = 'laravel_pdo';

    /** @param array<string, mixed> $params */
    public static function connection(array $params): PDOConnection
    {
        $pdo = $params[self::PARAM] ?? null;

        if (! $pdo instanceof PDO) {
            throw new LogicException('The Laravel PDO was not passed to the DBAL driver.');
        }

        return new PDOConnection($pdo);
    }
}
