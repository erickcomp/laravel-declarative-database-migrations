<?php

declare(strict_types=1);

namespace ErickComp\LaravelDeclarativeDatabaseMigrations\Console;

use ErickComp\DeclarativeDatabaseMigrations\Config\Config;
use ErickComp\DeclarativeDatabaseMigrations\Definition\Database;
use ErickComp\DeclarativeDatabaseMigrations\Generation\DefinitionGenerator;
use ErickComp\DeclarativeDatabaseMigrations\Generation\GenerationOptions;
use ErickComp\DeclarativeDatabaseMigrations\Loader\DefinitionLoader;
use ErickComp\LaravelDeclarativeDatabaseMigrations\Dbal\ConnectionFactory;
use Illuminate\Console\Command;

/**
 * The package's schema-from-db, as an Artisan command. Not schema:dump, which Laravel already
 * uses for its SQL schema files.
 */
final class SchemaFromDbCommand extends Command
{
    protected $signature = 'ddm:from-db
        {--database= : The database connection to use}
        {--out= : Directory to write to (default: the first of "paths"); with --format=dbml it may name the .dbml file}
        {--tables= : Only these tables, comma-separated: names, globs or /regex/}
        {--split-table=* : Split table pattern to use, such as log_{year}, instead of guessing}
        {--no-split-tables : Do not look for split tables: one file per table}
        {--format=php : php (one file per table or split table) or dbml (one DBML file)}
        {--force : Overwrite files that already exist}
        {--dry-run : Print the files instead of writing them}';

    protected $description = 'Write schema definition files from the existing database, suggesting split tables';

    public function handle(ConnectionFactory $connections, Config $config): int
    {
        $connection = $connections->make($this->option('database') ?? config('declarative-migrations.connection'));
        $out        = $this->option('out');
        $format     = (string) $this->option('format');
        $dbmlFile   = 'schema.dbml';

        // With --format=dbml, --out may name the file itself.
        if ($format === GenerationOptions::DBML && is_string($out) && str_ends_with(strtolower($out), '.dbml')) {
            $dbmlFile = basename($out);
            $out      = dirname($out);
        }

        $directory  = is_string($out) && $out !== '' ? $out : ($config->paths[0] ?? database_path('schema'));
        $existing   = array_values(array_filter($config->paths, static fn (string $p): bool => file_exists($p)));
        $declared   = $existing === [] ? new Database() : DefinitionLoader::for($config)->load($existing);
        $tables     = $this->option('tables');

        $result = (new DefinitionGenerator($connection, $config))->generate($declared, new GenerationOptions(
            tables: is_string($tables) && $tables !== '' ? array_values(array_filter(array_map(trim(...), explode(',', $tables)))) : [],
            splitTables: array_values(array_map(strval(...), (array) $this->option('split-table'))),
            guessSplitTables: ! $this->option('no-split-tables'),
            format: $format,
            dbmlFile: $dbmlFile,
        ));

        if ($result->skipped !== []) {
            $this->line(sprintf('Already declared, left out: %s.', implode(', ', $result->skipped)));
        }

        if ($result->isEmpty()) {
            $this->line('Nothing to generate: every table is declared or ignored.');

            return self::SUCCESS;
        }

        $display = static fn (string $path): string => str_starts_with($path, base_path() . '/') ? substr($path, strlen(base_path()) + 1) : $path;

        if ($this->option('dry-run')) {
            foreach ($result->files as $name => $code) {
                $this->comment('// ' . $display(rtrim($directory, '/\\') . '/' . $name));
                $this->output->writeln($code, \Symfony\Component\Console\Output\OutputInterface::OUTPUT_RAW);
            }
        } else {
            $taken = $result->existingFiles($directory);

            if ($taken !== [] && ! $this->option('force')) {
                $this->error(sprintf('These files already exist: %s. Nothing was written; use --force to overwrite them.', implode(', ', $taken)));

                return self::FAILURE;
            }

            $result->write($directory);
        }

        foreach ($result->summary($directory, $display) as $line) {
            $this->output->writeln($line, \Symfony\Component\Console\Output\OutputInterface::OUTPUT_RAW);
        }

        return self::SUCCESS;
    }
}
