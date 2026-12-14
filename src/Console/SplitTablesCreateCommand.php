<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Console;

use ErickComp\DeclarativeDatabaseMigrations\Config\Config;
use ErickComp\DeclarativeDatabaseMigrations\Definition\Database;
use ErickComp\DeclarativeDatabaseMigrations\Execution\Migrator;
use ErickComp\DeclarativeDatabaseMigrations\Loader\DefinitionLoader;
use ErickComp\DeclarativeDatabaseMigrations\Plan\Plan;
use ErickComp\DeclarativeDatabaseMigrations\Plan\Step;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal\ConnectionFactory;
use Illuminate\Console\Command;

final class SplitTablesCreateCommand extends Command
{
    protected $signature = 'ddm:split-tables:create
        {split-tables?* : Split tables, by name or pattern (default: all)}
        {--database= : The database connection to use}
        {--ahead= : Periods ahead to create this time, instead of ensureAhead()}
        {--dry-run : Show the tables that would be created}';

    protected $description = 'Create the missing tables of split tables (such as next year\'s log_2027); never alters nor drops anything';

    public function handle(ConnectionFactory $connections, Config $config, Database $database): int
    {
        $connection = $connections->make($this->option('database') ?? config('declarative-migrations.connection'));
        $ahead      = $this->option('ahead');
        $dryRun     = (bool) $this->option('dry-run');

        if ($ahead !== null && (! is_string($ahead) || ! ctype_digit($ahead))) {
            $this->error('--ahead needs a number of periods, such as 1.');

            return self::FAILURE;
        }

        $result = (new Migrator($connection, $config))->createSplitTables(
            $database,
            array_values(array_map(strval(...), (array) $this->argument('split-tables'))),
            $ahead === null ? null : (int) $ahead,
            function (Plan $plan) use ($dryRun): bool {
                foreach ($plan->notices as $notice) {
                    $this->line('notice: ' . $notice);
                }

                if ($plan->isEmpty()) {
                    $this->line('Nothing to create: every required table exists.');
                } elseif ($dryRun) {
                    foreach ($plan->steps as $step) {
                        $this->line('would ' . $step->description);
                    }
                }

                return ! $dryRun;
            },
            function (Step $step): void {
                $this->components->task($step->description);
            },
            (new DefinitionLoader())->fingerprint($config->paths),
        );

        if ($result->applied && ! $result->plan->isEmpty()) {
            $this->components->info(sprintf('Split tables created (run #%d in %s).', (int) $result->runId, $config->stateTable));
        }

        return self::SUCCESS;
    }
}
