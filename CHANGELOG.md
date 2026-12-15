# Changelog

All notable changes to this package are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the package uses
[Semantic Versioning](https://semver.org).

## [1.0.0]

First stable release, for erickcomp/php-declarative-database-migrations 1.x and Laravel 13.

### Added

- Service provider (auto-discovered) and publishable configuration; columns are NOT NULL unless
  `nullable()`, as in Laravel's schema builder.
- Uses the application's database connections, with `--database` on every command.
- Artisan commands: `ddm:plan`, `ddm:apply`, `ddm:history`, `ddm:from-db`, `ddm:patches`,
  `ddm:patches:mark-applied`, `ddm:split-tables:create`, `ddm:split-tables:drop` and
  `ddm:split-tables:list`.
- Data patches resolved through the container; `database/patches` is optional.
- PHP and DBML definitions in `database/schema`.

[1.0.0]: https://github.com/erickcomp/laravel-declarative-database-migrations/releases/tag/v1.0.0
