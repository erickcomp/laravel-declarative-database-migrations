<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Console;

use ErickComp\DeclarativeDatabaseMigrations\Config\Config;
use ErickComp\DeclarativeDatabaseMigrations\Definition\Database;
use ErickComp\DeclarativeDatabaseMigrations\Execution\Migrator;
use ErickComp\DeclarativeDatabaseMigrations\Loader\DefinitionLoader;
use ErickComp\DeclarativeDatabaseMigrations\Plan\Plan;
use ErickComp\DeclarativeDatabaseMigrations\Plan\SavedPlan;
use ErickComp\DeclarativeDatabaseMigrations\Plan\SkipDestructive;
use ErickComp\DeclarativeDatabaseMigrations\Plan\Step;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal\ConnectionFactory;
use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;

final class ApplyCommand extends Command
{
    use ConfirmableTrait;

    protected $signature = 'schema:apply
        {plan? : A plan file saved with "schema:plan --out"; it runs only if planning now gives the same plan}
        {--database= : The database connection to use}
        {--allow-destructive : Allow steps that drop columns or tables, or narrow types}
        {--skip-destructive= : Leave these destructive steps pending: comma-separated tables or table.column}
        {--skip-destructive-all : Leave every destructive step pending}
        {--force : Do not ask for confirmation}';

    protected $description = 'Bring the database to the declared schema, or run a plan saved with "schema:plan --out"';

    public function handle(ConnectionFactory $connections, Config $config, Database $database): int
    {
        $planFile   = $this->argument('plan');
        $saved      = is_string($planFile) && $planFile !== '' ? SavedPlan::read($planFile) : null;
        $connection = $connections->make($this->option('database') ?? config('declarative-migrations.connection'));
        $migrator   = new Migrator($connection, $config);

        $review = function (Plan $plan) use ($saved): bool {
            if ($saved !== null) {
                $this->line(sprintf('Saved plan from %s, still valid:', $saved->createdAt->format('Y-m-d H:i:s P')));
            }

            $this->output->write($plan->toText());

            if ($plan->isEmpty() || $this->option('force')) {
                return true;
            }

            $confirmed = $this->laravel->environment('production')
                ? $this->confirmToProceed()
                : ! $this->input->isInteractive() || $this->confirm('Apply this plan?');

            if (! $confirmed) {
                $this->line('Nothing was changed.');
            }

            return $confirmed;
        };

        $onStep = function (Step $step): void {
            $this->components->task($step->phase->label() . ': ' . $step->description);
        };

        $allowDestructive = (bool) $this->option('allow-destructive');
        $definitionHash   = (new DefinitionLoader())->fingerprint($config->paths);
        $skip             = $this->skip();

        $result = $saved === null
            ? $migrator->apply($database, $allowDestructive, $review, $onStep, $definitionHash, skip: $skip)
            : $migrator->applySaved($saved, $database, $allowDestructive, $review, $onStep, $definitionHash, skip: $skip);

        if (! $result->applied) {
            return self::FAILURE;
        }

        if (! $result->plan->isEmpty()) {
            $this->components->info(sprintf('Schema applied (run #%d in %s).', (int) $result->runId, $config->stateTable));
        }

        return self::SUCCESS;
    }

    private function skip(): SkipDestructive
    {
        $list = $this->option('skip-destructive');

        if ($this->option('skip-destructive-all')) {
            if (is_string($list) && $list !== '') {
                throw new \InvalidArgumentException('Use --skip-destructive or --skip-destructive-all, not both.');
            }

            return SkipDestructive::all();
        }

        return is_string($list) && $list !== '' ? SkipDestructive::fromList($list) : SkipDestructive::none();
    }
}
