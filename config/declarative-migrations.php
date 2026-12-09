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

];
