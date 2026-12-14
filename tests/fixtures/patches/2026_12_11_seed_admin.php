<?php

use Doctrine\DBAL\Connection;
use ErickComp\DeclarativeDatabaseMigrations\Patch\DataPatch;
use Illuminate\Contracts\Config\Repository;

// A class name: the bridge builds it with the container, so the constructor gets the config.
final class SeedAdminPatch extends DataPatch
{
    public function __construct(private readonly Repository $config)
    {
    }

    public function apply(Connection $db): void
    {
        $db->insert('users', ['email' => $this->config->get('app.admin_email'), 'name' => 'Admin']);
    }
}

return SeedAdminPatch::class;
