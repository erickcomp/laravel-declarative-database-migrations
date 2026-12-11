<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Console;

use ErickComp\DeclarativeDatabaseMigrations\Config\Config;
use ErickComp\DeclarativeDatabaseMigrations\Definition\Database;
use ErickComp\DeclarativeDatabaseMigrations\Execution\Migrator;
use ErickComp\DeclarativeDatabaseMigrations\Patch\PatchStatus;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal\ConnectionFactory;
use Illuminate\Console\Command;

final class PatchesCommand extends Command
{
    protected $signature = 'schema:patches
        {--database= : The database connection to use}';

    protected $description = 'List the data patches: pending, applied, marked as applied, or changed since';

    public function handle(ConnectionFactory $connections, Config $config, Database $database): int
    {
        $connection = $connections->make($this->option('database') ?? config('declarative-migrations.connection'));
        $status     = (new Migrator($connection, $config))->patchStatus($database);

        if ($status === []) {
            $this->line('No data patches.');

            return self::SUCCESS;
        }

        $this->table(
            ['Patch', 'Status', 'Runs', 'Applied', 'Apply', 'By'],
            array_map(static fn (PatchStatus $s): array => [
                $s->id,
                $s->status,
                $s->phase?->describe() ?? '',
                $s->applied?->appliedAt->format('Y-m-d H:i:s') ?? '',
                $s->applied?->runId === null ? '' : '#' . $s->applied->runId,
                $s->applied->appliedBy ?? '',
            ], $status),
        );

        $pending = count(array_filter($status, static fn (PatchStatus $s): bool => $s->status === PatchStatus::PENDING));

        $this->line($pending === 0 ? 'No pending data patches.' : sprintf('%d pending: they run on the next schema:apply.', $pending));

        foreach ($status as $s) {
            if ($s->status === PatchStatus::CHANGED) {
                $this->components->warn(sprintf('%s changed after it was applied; it does not run again. To run a new version, give it a new file name.', $s->id));
            }
        }

        return self::SUCCESS;
    }
}
