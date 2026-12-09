<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Console;

use ErickComp\DeclarativeDatabaseMigrations\Config\Config;
use ErickComp\DeclarativeDatabaseMigrations\State\StateTable;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal\ConnectionFactory;
use Illuminate\Console\Command;

final class HistoryCommand extends Command
{
    protected $signature = 'schema:history
        {--database= : The database connection to use}
        {--limit=20 : How many applies to list}';

    protected $description = 'List the latest schema applies recorded in the state table';

    public function handle(ConnectionFactory $connections, Config $config): int
    {
        $connection = $connections->make($this->option('database') ?? config('declarative-migrations.connection'));
        $records    = (new StateTable($connection, $config->stateTable))->history(max(1, (int) $this->option('limit')));

        if ($records === []) {
            $this->line('No apply recorded yet.');

            return self::SUCCESS;
        }

        $this->table(
            ['#', 'Started', 'Status', 'Source', 'Steps', 'Duration', 'Plan', 'By'],
            array_map(static fn ($r): array => [
                $r->id,
                $r->startedAt->format('Y-m-d H:i:s'),
                $r->status->value,
                $r->source,
                sprintf('%d/%d', $r->stepsDone, $r->stepsTotal),
                $r->durationMs === null ? '' : sprintf('%.1f s', $r->durationMs / 1000),
                substr($r->planHash, 0, 12),
                (string) $r->appliedBy,
            ], $records),
        );

        foreach ($records as $r) {
            if ($r->error !== null) {
                $this->components->warn(sprintf('#%d: %s', $r->id, $r->error));
            }
        }

        return self::SUCCESS;
    }
}
