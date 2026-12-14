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

final class SplitTablesDropCommand extends Command
{
    protected $signature = 'ddm:split-tables:drop
        {split-table : Split table, by name or pattern}
        {keys?* : Tables to drop by key, such as 2019 2020}
        {--before= : Drop every table older than this key, such as 2022}
        {--database= : The database connection to use}
        {--force : Do not ask for confirmation}';

    protected $description = 'Drop old tables of a split table, such as log_2019 (destructive)';

    public function handle(ConnectionFactory $connections, Config $config, Database $database): int
    {
        $connection = $connections->make($this->option('database') ?? config('declarative-migrations.connection'));
        $before     = $this->option('before');

        $result = (new Migrator($connection, $config))->dropSplitTables(
            $database,
            (string) $this->argument('split-table'),
            array_values(array_map(strval(...), (array) $this->argument('keys'))),
            is_string($before) && $before !== '' ? $before : null,
            function (Plan $plan): bool {
                if ($plan->isEmpty()) {
                    if ($plan->notices === []) {
                        $this->line('Nothing to drop.');
                    }

                    foreach ($plan->notices as $notice) {
                        $this->line('notice: ' . $notice);
                    }

                    return true;
                }

                $this->line(sprintf('Dropping %d %s (destructive):', count($plan->steps), count($plan->steps) === 1 ? 'table' : 'tables'));

                foreach ($plan->steps as $step) {
                    $this->line('  ' . $step->description);
                }

                foreach ($plan->notices as $notice) {
                    $this->line('notice: ' . $notice);
                }

                if ($this->option('force')) {
                    return true;
                }

                if (! $this->input->isInteractive()) {
                    $this->error('Not interactive: use --force to drop. Nothing was changed.');

                    return false;
                }

                if (! $this->confirm('Drop these tables?')) {
                    $this->line('Nothing was changed.');

                    return false;
                }

                return true;
            },
            function (Step $step): void {
                $this->components->task($step->description);
            },
            (new DefinitionLoader())->fingerprint($config->paths),
        );

        if (! $result->applied) {
            return self::FAILURE;
        }

        if (! $result->plan->isEmpty()) {
            $this->components->info(sprintf('Tables dropped (run #%d in %s).', (int) $result->runId, $config->stateTable));
        }

        return self::SUCCESS;
    }
}
