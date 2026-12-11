<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations;

use ErickComp\DeclarativeDatabaseMigrations\Config\Config;
use ErickComp\DeclarativeDatabaseMigrations\Definition\Database;
use ErickComp\DeclarativeDatabaseMigrations\Families\Families;
use ErickComp\DeclarativeDatabaseMigrations\Loader\DefinitionLoader;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\ApplyCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\HistoryCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\PlanCommand;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Console\SchemaFromDbCommand;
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

            return Config::fromArray($config);
        });

        // The definition is loaded on first use only.
        $this->app->singleton(Database::class, static fn (Application $app): Database => DefinitionLoader::for($app->make(Config::class))->load($app->make(Config::class)->paths));

        $this->app->singleton(Families::class, static fn (Application $app): Families => new Families(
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

        $this->commands([PlanCommand::class, ApplyCommand::class, HistoryCommand::class, SchemaFromDbCommand::class]);
    }
}
