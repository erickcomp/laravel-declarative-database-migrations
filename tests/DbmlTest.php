<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Tests;

use ErickComp\DeclarativeDatabaseMigrations\Plan\PlanningException;
use ErickComp\LaravelDeclarativeDatabaseMigrations\DeclarativeMigrationsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase;

final class DbmlTest extends TestCase
{
    private string $dir;

    protected function getPackageProviders($app): array
    {
        return [DeclarativeMigrationsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $this->dir = sys_get_temp_dir() . '/ddm-dbml-' . bin2hex(random_bytes(4));
        mkdir($this->dir);

        file_put_contents($this->dir . '/schema.dbml', <<<'DBML'
            Table users {
              id bigint [pk, increment]
              email varchar(190) [not null, unique]
            }

            /* @ddm
            Table users {
              dropped {
                column legacy_hash { dropped [at: '2026-12-01'] }
              }
            }
            */
            DBML);

        $app['config']->set('database.default', 'testing');
        $app['config']->set('declarative-migrations.paths', [$this->dir]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }

        @rmdir($this->dir);

        parent::tearDown();
    }

    public function testDbmlFilesAreReadFromTheConfiguredPaths(): void
    {
        $this->artisan('schema:apply', ['--force' => true])->assertSuccessful();

        self::assertTrue(Schema::hasColumns('users', ['id', 'email']));

        $this->artisan('schema:plan', ['--exit-code' => true])
            ->expectsOutputToContain('Nothing to do')
            ->assertExitCode(0);
    }

    public function testSkipDestructiveLeavesTheNamedDropPending(): void
    {
        Schema::create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('email', 190)->unique();
            $table->string('legacy_hash', 32)->nullable();
        });

        $this->artisan('schema:apply', ['--force' => true, '--allow-destructive' => true, '--skip-destructive' => 'users.legacy_hash'])
            ->expectsOutputToContain('skipped (destructive, still pending)')
            ->assertSuccessful();

        self::assertTrue(Schema::hasColumn('users', 'legacy_hash'));

        $this->artisan('schema:apply', ['--force' => true, '--allow-destructive' => true])->assertSuccessful();

        self::assertFalse(Schema::hasColumn('users', 'legacy_hash'));
    }

    public function testSkipDestructiveAllLeavesEveryDropPending(): void
    {
        Schema::create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('email', 190)->unique();
            $table->string('legacy_hash', 32)->nullable();
        });

        $this->artisan('schema:apply', ['--force' => true, '--skip-destructive-all' => true])->assertSuccessful();

        self::assertTrue(Schema::hasColumn('users', 'legacy_hash'));
    }

    public function testSkipDestructiveRefusesAnUnknownName(): void
    {
        $this->expectException(PlanningException::class);

        $this->artisan('schema:apply', ['--force' => true, '--skip-destructive' => 'users.nope'])->run();
    }
}
