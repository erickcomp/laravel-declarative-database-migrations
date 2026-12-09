<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Tests;

use ErickComp\DeclarativeDatabaseMigrations\Families\Families;
use ErickComp\LaravelDeclarativeDatabaseMigrations\DeclarativeMigrationsServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase;

final class BridgeTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [DeclarativeMigrationsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('declarative-migrations.paths', [__DIR__ . '/fixtures/schema']);
    }

    public function testPlanShowsChangesWithoutApplyingThem(): void
    {
        $this->artisan('schema:plan', ['--exit-code' => true])
            ->expectsOutputToContain('create table users')
            ->assertExitCode(2);

        self::assertFalse(Schema::hasTable('users'));
    }

    public function testApplyUsesLaravelsConnection(): void
    {
        $year = (int) date('Y');

        $this->artisan('schema:apply', ['--force' => true])->assertSuccessful();

        // Same PDO as Laravel: the in-memory SQLite database sees the new tables.
        self::assertTrue(Schema::hasTable('users'));
        self::assertTrue(Schema::hasTable('log_' . $year));
        self::assertTrue(Schema::hasTable('log_' . ($year + 1)));

        DB::table('users')->insert(['email' => 'a@example.com', 'name' => 'Ana']);
        self::assertSame(1, DB::table('users')->count());

        $this->artisan('schema:plan', ['--exit-code' => true])
            ->expectsOutputToContain('Nothing to do')
            ->assertExitCode(0);
    }

    public function testMigrationsTableIsIgnoredByDefault(): void
    {
        Schema::create('migrations', static function ($table): void {
            $table->increments('id');
            $table->string('migration');
        });

        $this->artisan('schema:plan')->doesntExpectOutputToContain('migrations')->assertSuccessful();
    }

    public function testFamiliesAtRuntime(): void
    {
        $families = $this->app->make(Families::class);

        self::assertSame('log_2031', $families->ensure('log', 2031));
        self::assertTrue(Schema::hasTable('log_2031'));
        self::assertSame('log_' . date('Y'), $families->tableFor('log', now()));
    }
}
