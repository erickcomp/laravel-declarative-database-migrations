<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Console;

use ErickComp\DeclarativeDatabaseMigrations\Config\Config;
use ErickComp\DeclarativeDatabaseMigrations\Definition\Database;
use ErickComp\DeclarativeDatabaseMigrations\Execution\Executor;
use ErickComp\DeclarativeDatabaseMigrations\Plan\Planner;
use ErickComp\DeclarativeDatabaseMigrations\Plan\Step;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal\ConnectionFactory;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

final class ApplyCommand extends Command
{
    use ConfirmableTrait;

    protected $signature = 'schema:apply
        {--database= : The database connection to use}
        {--allow-destructive : Allow steps that drop columns or tables, or narrow types}
        {--force : Do not ask for confirmation}';

    protected $description = 'Bring the database to the declared schema';

    public function handle(ConnectionFactory $connections, Config $config, Database $database): int
    {
        $connection = $connections->make($this->option('database') ?? config('declarative-migrations.connection'));
        $plan       = (new Planner($connection, $config))->plan($database);

        $this->output->write($plan->toText());

        if ($plan->isEmpty()) {
            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            $confirmed = $this->laravel->environment('production')
                ? $this->confirmToProceed()
                : ! $this->input->isInteractive() || $this->confirm('Apply this plan?');

            if (! $confirmed) {
                $this->line('Nothing was changed.');

                return self::FAILURE;
            }
        }

        (new Executor($connection))->apply(
            $plan,
            (bool) $this->option('allow-destructive'),
            function (Step $step): void {
                $this->components->task($step->phase->label() . ': ' . $step->description);
            },
        );

        $this->components->info('Schema applied.');

        return self::SUCCESS;
    }
}
