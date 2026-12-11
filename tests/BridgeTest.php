<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Tests;

use ErickComp\DeclarativeDatabaseMigrations\Execution\StalePlan;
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

    public function testColumnsFollowLaravelsNullabilityRuleByDefault(): void
    {
        $this->artisan('schema:apply', ['--force' => true])->assertSuccessful();

        $columns = collect(Schema::getColumns('users'))->keyBy('name');

        self::assertFalse($columns['name']['nullable']);
        self::assertTrue($columns['created_at']['nullable']);
    }

    public function testDataPatchesRunOnceAndAreResolvedFromTheContainer(): void
    {
        config()->set('declarative-migrations.patches', [__DIR__ . '/fixtures/patches']);
        config()->set('app.admin_email', 'admin@example.com');

        $this->artisan('schema:patches')
            ->expectsOutputToContain('1 pending: they run on the next schema:apply.')
            ->assertSuccessful();

        $this->artisan('schema:plan')
            ->expectsOutputToContain('[patch before drops] data patch 2026_12_11_seed_admin')
            ->assertSuccessful();

        $this->artisan('schema:apply', ['--force' => true])->assertSuccessful();

        self::assertSame(['admin@example.com'], DB::table('users')->pluck('email')->all());
        self::assertTrue(Schema::hasTable('ddm_data_patches'));

        $this->artisan('schema:plan', ['--exit-code' => true])
            ->expectsOutputToContain('Nothing to do')
            ->assertExitCode(0);

        $this->artisan('schema:patches')
            ->expectsOutputToContain('No pending data patches.')
            ->assertSuccessful();

        $this->artisan('schema:patches:mark-applied', ['patches' => ['2026_12_11_seed_admin']])
            ->expectsOutputToContain('2026_12_11_seed_admin was already recorded; left as it is.')
            ->assertSuccessful();
    }

    public function testMigrationsTableIsIgnoredByDefault(): void
    {
        Schema::create('migrations', static function ($table): void {
            $table->increments('id');
            $table->string('migration');
        });

        $this->artisan('schema:plan')->doesntExpectOutputToContain('migrations')->assertSuccessful();
    }

    public function testSavedPlanRoundTrip(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ddm-plan');

        try {
            $this->artisan('schema:plan', ['--out' => $file])->assertSuccessful();

            $saved = json_decode((string) file_get_contents($file), true);
            self::assertSame('create table users', $saved['steps'][0]['description']);
            self::assertFalse(Schema::hasTable('users'));

            $this->artisan('schema:apply', ['plan' => $file, '--force' => true])
                ->expectsOutputToContain('still valid')
                ->assertSuccessful();

            self::assertTrue(Schema::hasTable('users'));
            self::assertSame('applied', DB::table('ddm_schema_state')->value('status'));
            self::assertSame('saved', DB::table('ddm_schema_state')->value('source'));

            $this->artisan('schema:history')->expectsOutputToContain('applied')->assertSuccessful();
        } finally {
            @unlink($file);
        }
    }

    public function testStaleSavedPlanIsRefused(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'ddm-plan');

        try {
            $this->artisan('schema:plan', ['--out' => $file])->assertSuccessful();

            // The database changes before the apply.
            Schema::create('users', static function ($table): void {
                $table->id();
            });

            $this->expectException(StalePlan::class);
            $this->artisan('schema:apply', ['plan' => $file, '--force' => true])->run();
        } finally {
            @unlink($file);
        }
    }

    public function testFamiliesAtRuntime(): void
    {
        $families = $this->app->make(Families::class);

        self::assertSame('log_2031', $families->ensure('log', 2031));
        self::assertTrue(Schema::hasTable('log_2031'));
        self::assertSame('log_' . date('Y'), $families->tableFor('log', now()));
    }
}
