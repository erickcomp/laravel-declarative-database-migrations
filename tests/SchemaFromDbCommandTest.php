<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Tests;

use ErickComp\LaravelDeclarativeDatabaseMigrations\DeclarativeMigrationsServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase;

final class SchemaFromDbCommandTest extends TestCase
{
    private string $dir;

    protected function getPackageProviders($app): array
    {
        return [DeclarativeMigrationsServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $this->dir = sys_get_temp_dir() . '/ddm-schema-from-db-' . bin2hex(random_bytes(4));

        $app['config']->set('database.default', 'testing');
        $app['config']->set('declarative-migrations.paths', [$this->dir]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*.{php,dbml}', GLOB_BRACE) ?: [] as $file) {
            unlink($file);
        }

        @rmdir($this->dir);

        parent::tearDown();
    }

    public function testTablesCreatedByMigrationsBecomeDefinitionsWithAnEmptyPlan(): void
    {
        Schema::create('migrations', static function (Blueprint $table): void {
            $table->increments('id');
            $table->string('migration');
            $table->integer('batch');
        });

        Schema::create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('email', 190)->unique();
            $table->string('name', 120);
            $table->string('status', 20)->default('active')->index();
            $table->timestamps();
        });

        Schema::create('posts', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body')->nullable();
            $table->timestamps();
        });

        foreach ([2025, 2026] as $year) {
            Schema::create('log_' . $year, static function (Blueprint $table): void {
                $table->id();
                $table->string('level', 10);
                $table->text('message');
                $table->dateTime('created_at');
                $table->index(['level', 'created_at']);
            });
        }

        $this->artisan('schema:from-db')
            ->expectsOutputToContain('suggested family "log", pattern log_{year}')
            ->expectsOutputToContain('shows no changes')
            ->assertSuccessful();

        self::assertFileExists($this->dir . '/users.php');
        self::assertFileExists($this->dir . '/posts.php');
        self::assertFileExists($this->dir . '/log.php');
        self::assertFileDoesNotExist($this->dir . '/migrations.php');
        self::assertStringContainsString("->constrained()->cascadeOnDelete()", (string) file_get_contents($this->dir . '/posts.php'));

        $this->forgetDefinition();

        $this->artisan('schema:plan', ['--exit-code' => true])
            ->expectsOutputToContain('Nothing to do')
            ->assertExitCode(0);

        $this->artisan('schema:from-db')
            ->expectsOutputToContain('Nothing to generate')
            ->assertSuccessful();
    }

    public function testExistingFilesAreKeptWithoutForce(): void
    {
        Schema::create('notes', static function (Blueprint $table): void {
            $table->id();
            $table->text('body');
        });

        mkdir($this->dir);
        file_put_contents($this->dir . '/notes.php', "<?php\nreturn static function (\$s): void {};\n");

        $this->artisan('schema:from-db')
            ->expectsOutputToContain('already exist')
            ->assertFailed();

        $this->artisan('schema:from-db', ['--force' => true])->assertSuccessful();

        self::assertStringContainsString("\$s->table('notes'", (string) file_get_contents($this->dir . '/notes.php'));
    }

    public function testDbmlFormatWritesOneFileWithAnEmptyPlan(): void
    {
        Schema::create('users', static function (Blueprint $table): void {
            $table->id();
            $table->string('email', 190)->unique();
            $table->timestamps();
        });

        Schema::create('posts', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('title');
        });

        $this->artisan('schema:from-db', ['--format' => 'dbml', '--out' => $this->dir . '/app.dbml'])
            ->expectsOutputToContain('shows no changes')
            ->assertSuccessful();

        self::assertSame([$this->dir . '/app.dbml'], glob($this->dir . '/*.{php,dbml}', GLOB_BRACE));
        self::assertStringContainsString('Table posts {', (string) file_get_contents($this->dir . '/app.dbml'));

        $this->forgetDefinition();

        $this->artisan('schema:plan', ['--exit-code' => true])
            ->expectsOutputToContain('Nothing to do')
            ->assertExitCode(0);
    }

    /** The definition is a singleton loaded on first use; read the generated files again. */
    private function forgetDefinition(): void
    {
        $this->app->forgetInstance(\ErickComp\DeclarativeDatabaseMigrations\Definition\Database::class);
    }
}
