<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Console;

use ErickComp\DeclarativeDatabaseMigrations\Config\Config;
use ErickComp\DeclarativeDatabaseMigrations\Console\SplitTablesListCommand as CoreListCommand;
use ErickComp\DeclarativeDatabaseMigrations\Definition\Database;
use ErickComp\DeclarativeDatabaseMigrations\Execution\Migrator;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal\ConnectionFactory;
use Illuminate\Console\Command;

final class SplitTablesListCommand extends Command
{
    protected $signature = 'ddm:split-tables:list
        {split-tables?* : Split tables, by name or pattern (default: all)}
        {--database= : The database connection to use}';

    protected $description = 'List the tables of each split table: current, missing, frozen, differing from the template';

    public function handle(ConnectionFactory $connections, Config $config, Database $database): int
    {
        $connection = $connections->make($this->option('database') ?? config('declarative-migrations.connection'));
        $names      = array_values(array_map(strval(...), (array) $this->argument('split-tables')));
        $status     = (new Migrator($connection, $config))->splitTableStatus($database, $names);

        CoreListCommand::render($this->output, $database, $status, $names);

        return self::SUCCESS;
    }
}
