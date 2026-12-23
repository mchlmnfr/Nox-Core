<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Runs one SQL script and writes a log with the same file name.
 */

namespace Nox\Core\Foundation\Database;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

final class ScriptRunner
{
    /**
     * To receive the connection and the log folder
     *
     * @param BaseConnection<mixed, mixed> $connection
     */
    public function __construct(private readonly BaseConnection $connection, private readonly string $logFolder)
    {
    }

    /**
     * To run a script and return the path of its log
     */
    public function Run(string $scriptPath): string
    {
        $script = is_file($scriptPath) ? file_get_contents($scriptPath) : false;

        // To stop when the script cannot be read
        if ($script === false)
        {
            throw new RuntimeException('SQL script not found: ' . basename($scriptPath));
        }

        // To create the log folder on first use
        if (! is_dir($this->logFolder) && ! mkdir($this->logFolder, 0770, true))
        {
            throw new RuntimeException('The SQL log folder cannot be created.');
        }

        $logPath = rtrim($this->logFolder, '/\\') . DIRECTORY_SEPARATOR . basename($scriptPath, '.sql') . '.log';

        $this->WriteLog($logPath, 'START ' . basename($scriptPath) . ' sha256=' . hash('sha256', $script));

        // To record the result of the script, whether it works or not
        try
        {
            $result = $this->connection->simpleQuery($script);
            $error  = $result === false ? (string) $this->connection->error()['message'] : '';
        }
        catch (Throwable $exception)
        {
            $error = $exception->getMessage();
        }

        // To report a failed script
        if ($error !== '')
        {
            $this->WriteLog($logPath, 'FAILED ' . $error);

            throw new RuntimeException('SQL script failed: ' . basename($scriptPath) . '. ' . $error);
        }

        $this->WriteLog($logPath, 'COMPLETED');

        return $logPath;
    }

    /**
     * To add one line to the log and fail when it cannot be written
     */
    private function WriteLog(string $logPath, string $message): void
    {
        $line = gmdate('Y-m-d\TH:i:s\Z') . ' ' . $message . PHP_EOL;

        // To stop when no evidence of the run can be kept
        if (file_put_contents($logPath, $line, FILE_APPEND | LOCK_EX) === false)
        {
            throw new RuntimeException('The SQL log cannot be written.');
        }
    }
}
