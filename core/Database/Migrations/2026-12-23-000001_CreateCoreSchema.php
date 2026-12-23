<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Creates the core tables.
 */

namespace Nox\Core\Database\Migrations;

use Nox\Core\Foundation\Database\ScriptMigration;

class CreateCoreSchema extends ScriptMigration
{
    /**
     * To name the script of this migration
     */
    protected function ScriptBase(): string
    {
        return __DIR__ . '/../Scripts/20261223000001_create_core_schema';
    }

    /**
     * To mark the reverse step as destructive, because it drops every core table
     */
    protected function IsReverseDestructive(): bool
    {
        return true;
    }
}
