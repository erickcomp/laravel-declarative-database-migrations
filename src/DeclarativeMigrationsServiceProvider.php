<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations;

use ErickComp\DeclarativeDatabaseMigrations\Config\Config;
use ErickComp\DeclarativeDatabaseMigrations\Definition\Database;
use ErickComp\DeclarativeDatabaseMigrations\SplitTables\SplitTables;
use ErickComp\DeclarativeDatabaseMigrations\Loader\DefinitionLoader;
use ErickComp\DeclarativeDatabaseMigrations\Patch\DataPatch;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\ApplyCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\HistoryCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\PatchesCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\PatchesMarkAppliedCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\PlanCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\SchemaFromDbCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\SplitTablesCreateCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\SplitTablesDropCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\SplitTablesListCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal\ConnectionFactory;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class DeclarativeMigrationsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../config/declarative-migrations.php', 'declarative-migrations');

        $this->app->singleton(ConnectionFactory::class, static fn (Application $app): ConnectionFactory => new ConnectionFactory($app->make('db')));

        $this->app->singleton(Config::class, static function (Application $app): Config {
            /** @var array<string, mixed> $config */
            $config = $app->make('config')->get('declarative-migrations', []);

            // The default database/patches may not exist; paths set by the application must.
            $config['patches'] = array_values(array_filter(
                (array) ($config['patches'] ?? []),
                static fn (mixed $path): bool => $path !== $app->databasePath('patches') || is_dir($path),
            ));

            // Patch files that return a class name get it built by the container.
            $config['patch_resolver'] = static fn (string $class): DataPatch => $app->make($class);

            return Config::fromArray($config);
        });

        // The definition is loaded on first use only.
        $this->app->singleton(Database::class, static fn (Application $app): Database => DefinitionLoader::for($app->make(Config::class))->load($app->make(Config::class)->paths));

        $this->app->singleton(SplitTables::class, static fn (Application $app): SplitTables => new SplitTables(
            $app->make(ConnectionFactory::class)->make($app->make('config')->get('declarative-migrations.connection')),
            $app->make(Database::class),
        ));
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__ . '/../config/declarative-migrations.php' => $this->app->configPath('declarative-migrations.php'),
        ], 'declarative-migrations-config');

        $this->commands([
            PlanCommand::class,
            ApplyCommand::class,
            HistoryCommand::class,
            SchemaFromDbCommand::class,
            PatchesCommand::class,
            PatchesMarkAppliedCommand::class,
            SplitTablesCreateCommand::class,
            SplitTablesDropCommand::class,
            SplitTablesListCommand::class,
        ]);
    }
}
