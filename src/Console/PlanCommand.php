<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Console;

use ErickComp\DeclarativeDatabaseMigrations\Config\Config;
use ErickComp\DeclarativeDatabaseMigrations\Definition\Database;
use ErickComp\DeclarativeDatabaseMigrations\Plan\Planner;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal\ConnectionFactory;
use Illuminate\Console\Command;

final class PlanCommand extends Command
{
    public const int EXIT_CHANGES = 2;

    protected $signature = 'schema:plan
        {--database= : The database connection to use}
        {--sql : Print only the SQL statements}
        {--exit-code : Exit with 2 when the plan is not empty (CI drift check)}';

    protected $description = 'Show what schema:apply would change, without changing anything';

    public function handle(ConnectionFactory $connections, Config $config, Database $database): int
    {
        $connection = $connections->make($this->option('database') ?? config('declarative-migrations.connection'));
        $plan       = (new Planner($connection, $config))->plan($database);

        $this->output->write($this->option('sql')
            ? implode(";\n", $plan->toSql()) . ($plan->isEmpty() ? '' : ";\n")
            : $plan->toText());

        return $this->option('exit-code') && ! $plan->isEmpty() ? self::EXIT_CHANGES : self::SUCCESS;
    }
}
