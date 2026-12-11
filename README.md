# Laravel bridge for Declarative Database Migrations

Laravel 13+ integration for
[erickcomp/php-declarative-database-migrations](https://github.com/erickcomp/php-declarative-database-migrations):
describe the schema in PHP or DBML, review the plan with `schema:plan`, apply it with `schema:apply`.

> Status: early development. Not on Packagist yet; install from GitHub.

## Installation

```json
{
    "repositories": [
        { "type": "vcs", "url": "https://github.com/erickcomp/php-declarative-database-migrations" },
        { "type": "vcs", "url": "https://github.com/erickcomp/laravel-declarative-database-migrations" }
    ],
    "require": {
        "erickcomp/laravel-declarative-database-migrations": "dev-master"
    }
}
```

The service provider is discovered automatically. To publish the configuration:

```bash
php artisan vendor:publish --tag=declarative-migrations-config
```

## Usage

Put definition files in `database/schema` (see the core package for the full API). They can be
PHP files or [DBML files](https://github.com/erickcomp/php-declarative-database-migrations/blob/master/docs/dbml.md),
or both:

```php
// database/schema/users.php
use ErickComp\DeclarativeDatabaseMigrations\Definition\{Database, Table};

return static function (Database $s): void {
    $s->table('users', function (Table $t) {
        $t->id();
        $t->string('email', 190)->unique();
        $t->string('name', 120);
        $t->timestamps();
    });

    $s->family('log', 'log_{year}', function (Table $t) {
        $t->id();
        $t->string('level', 10);
        $t->text('message');
        $t->dateTime('created_at');
    })->ensureAhead(1);
};
```

```bash
php artisan schema:plan                       # what would change
php artisan schema:plan --exit-code           # exit 2 when there are changes (CI drift check)
php artisan schema:apply                      # asks for confirmation; in production, like migrate
php artisan schema:apply --force --allow-destructive
php artisan schema:apply --allow-destructive --skip-destructive=orders,users.legacy_hash  # leave these pending
php artisan schema:apply --skip-destructive-all   # destructive steps stay pending
php artisan schema:plan --database=reporting  # another connection from config/database.php
php artisan schema:plan --out plan.json       # save the plan to review and apply later
php artisan schema:apply plan.json            # run a saved plan, only if it is still valid
php artisan schema:history                    # latest applies, from the state table
php artisan schema:patches                    # data patches: pending, applied, marked, changed
php artisan schema:patches:mark-applied 2026_12_11_split_full_name   # record without running
php artisan schema:from-db                    # write definition files from the existing database
```

A typical deploy: CI runs `schema:plan --out plan.json` against a copy of production and attaches
the file to the pull request; the deploy runs `schema:apply plan.json --force`. If the database,
the definition or the data changed in between, the apply refuses and changes nothing.
Every apply is recorded in `ddm_schema_state`, and two applies never run at the same time on
the same database (see the core package's README for how the lock works on each database).

The commands use the PDO of Laravel's own connection, so they see the same database and
transaction as the application (in-memory SQLite in tests included).

### Table families at runtime

```php
use ErickComp\DeclarativeDatabaseMigrations\Families\Families;

$families = app(Families::class);

$table = $families->tableFor('log', now());     // "log_2026"
$families->ensure('log', now()->addYear());      // creates log_2027 from the template if missing

DB::table($table)->insert([...]);
```

### Data patches

For data changes the schema cannot express (splitting a column, moving rows, removing
duplicates), put a file in `database/patches`. It runs once per database, inside
`schema:apply`, and the file name is its id:

```php
// database/patches/2026_12_11_split_full_name.php
use Doctrine\DBAL\Connection;
use ErickComp\DeclarativeDatabaseMigrations\Patch\DataPatch;

return new class extends DataPatch {
    public function apply(Connection $db): void
    {
        $db->executeStatement("UPDATE users SET first_name = ..., last_name = ... WHERE first_name IS NULL");
    }
};
```

A file may return a class name instead (`return SplitFullName::class;`); the bridge builds it
with the container, so its constructor can receive services. Patches run by default after new
columns exist and before columns are dropped (`phase()` changes that), are recorded in
`ddm_data_patches`, and show up in `schema:plan`. See the core package's README for phases,
dependencies and failures.

### Alongside classic migrations

The `migrations` table is in the default `ignore` list, so existing migrations keep working
while tables move to declarative definitions. Index and foreign key names follow Laravel's
convention, so tables created by migrations compare equal.

### Adopting it in an existing project

`schema:from-db` writes the definition files for the tables that are not declared yet, so a
project with years of migrations can switch without writing its schema by hand. It is the core
package's `ddm schema-from-db` (not to be confused with Laravel's `schema:dump`, which writes SQL files).

```bash
php artisan schema:from-db                    # into database/schema (the first of "paths")
php artisan schema:from-db --tables='users,orders_*' --dry-run
php artisan schema:from-db --family='log_{year}'
php artisan schema:from-db --no-families --force
php artisan schema:from-db --format=dbml --out database/schema/app.dbml   # one DBML file
```

Right after it, `schema:plan` shows no changes. Tables whose names differ only by a number
(`log_2025`, `log_2026`) are suggested as a family; the `migrations` table and the other
ignored tables are left out. See the core package's README for the details.

## Configuration

`config/declarative-migrations.php`: `connection`, `paths`, `ignore`, `undeclared`
(`report`, `fail` or `prune` per object kind), `state_table`, `lock_timeout`, `patches`, `patches_table`,
`php.nullable_by_default` and `dbml.explicit_nullability`. See the comments in the file.

Unlike the core package, the bridge uses Laravel's rule for PHP definitions by default: columns
are NOT NULL unless they say `nullable()`, as in Laravel migrations. Set
`'php' => ['nullable_by_default' => true]` for SQL's rule (NULL unless `notNull()`). DBML files
always follow DBML's rule.

## License

MIT
