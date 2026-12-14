<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Console;

use ErickComp\DeclarativeDatabaseMigrations\Config\Config;
use ErickComp\DeclarativeDatabaseMigrations\Definition\Database;
use ErickComp\DeclarativeDatabaseMigrations\Execution\Migrator;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal\ConnectionFactory;
use Illuminate\Console\Command;

final class PatchesMarkAppliedCommand extends Command
{
    protected $signature = 'schema:patches:mark-applied
        {patches* : Ids of the patches (file names without .php)}
        {--database= : The database connection to use}';

    protected $description = 'Record data patches as applied without running them (changes already made by hand)';

    public function handle(ConnectionFactory $connections, Config $config, Database $database): int
    {
        $connection = $connections->make($this->option('database') ?? config('declarative-migrations.connection'));
        /** @var list<string> $ids */
        $ids    = array_values((array) $this->argument('patches'));
        $marked = (new Migrator($connection, $config))->markPatchesApplied($database, $ids);

        foreach ($ids as $id) {
            in_array($id, $marked, true)
                ? $this->components->info(sprintf('%s marked as applied; it will not run.', $id))
                : $this->line(sprintf('%s was already recorded; left as it is.', $id));
        }

        return self::SUCCESS;
    }
}
