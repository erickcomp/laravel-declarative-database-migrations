<?php

return [

    /*
     | Database connection to manage, as named in config/database.php.
     | null uses the default connection.
     */
    'connection' => env('DDM_CONNECTION'),

    /*
     | Directories (or files) with schema definitions. Every .php file is loaded, in path order.
     */
    'paths' => [
        database_path('schema'),
    ],

    /*
     | Tables (and "table.column" names) the package never touches nor reports:
     | exact names, globs ("telescope_*") or regexes ("/^tmp_\d+$/").
     | The "migrations" table is listed so that classic migrations can live alongside.
     */
    'ignore' => [
        'migrations',
    ],

    /*
     | What to do with objects that exist in the database but are not declared:
     | "report" (warning), "fail" (refuse to plan) or "prune" (drop; tables and columns
     | then need --allow-destructive).
     */
    'undeclared' => [
        'tables' => 'report',
        'columns' => 'report',
        'indexes' => 'prune',
        'foreign_keys' => 'prune',
    ],

    /*
     | Table where every schema:apply is recorded (status, steps, errors, hashes, duration).
     | Created on the first apply and never part of the plan.
     */
    'state_table' => 'ddm_schema_state',

    /*
     | Seconds schema:apply waits for another apply on the same database before giving up.
     */
    'lock_timeout' => 60,

    /*
     | Data patches: PHP files that return a DataPatch and run once per database, inside
     | schema:apply. The file name is the id. A file may return a class name instead; the class
     | is then resolved from the container. A missing database/patches directory is fine.
     */
    'patches' => [
        database_path('patches'),
    ],

    /*
     | Table where the data patches that ran are recorded. Never part of the plan.
     */
    'patches_table' => 'ddm_data_patches',

    /*
     | PHP definition files: false is Laravel's rule (columns are NOT NULL unless they say
     | nullable()); true is SQL's and DBML's (NULL unless they say notNull()).
     */
    'php' => [
        'nullable_by_default' => false,
    ],

    /*
     | DBML files: columns are nullable unless they say "not null", as in every DBML tool.
     | With explicit_nullability, every column must say "null" or "not null".
     */
    'dbml' => [
        'explicit_nullability' => false,
    ],

];
