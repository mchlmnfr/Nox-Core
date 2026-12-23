<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Base class for migrations that run a named SQL script.
 */

namespace Nox\Core\Foundation\Database;

use CodeIgniter\Database\Migration;
use RuntimeException;

abstract class ScriptMigration extends Migration
{
    /**
     * To return the full path of the script, without its ".sql" ending
     */
    abstract protected function ScriptBase(): string;

    /**
     * To say if reversing this migration deletes stored data
     */
    abstract protected function IsReverseDestructive(): bool;

    /**
     * To apply the migration
     */
    public function up(): void
    {
        $this->RunScript($this->ScriptBase() . '.sql');
    }

    /**
     * To reverse the migration
     */
    public function down(): void
    {
        // To protect production data, which must be restored from a verified backup instead
        if ($this->IsReverseDestructive() && ENVIRONMENT === 'production')
        {
            throw new RuntimeException('This migration cannot be reversed in production, because that deletes data.');
        }

        $this->RunScript($this->ScriptBase() . '_reverse.sql');
    }

    /**
     * To run one script on the connection of this migration
     */
    private function RunScript(string $scriptPath): void
    {
        (new ScriptRunner($this->db, WRITEPATH . 'logs/sql'))->Run($scriptPath);
    }
}
