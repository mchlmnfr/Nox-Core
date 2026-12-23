<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Command that applies or reverses database changes as the schema owner.
 */

namespace Nox\Core\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Database\MigrationRunner;
use Config\Migrations;
use Throwable;

class Migrate extends BaseCommand
{
    protected $group       = 'NOX Core';
    protected $name        = 'nox:migrate';
    protected $description = 'Applies new database changes, or reverses the last group of changes.';
    protected $usage       = 'nox:migrate [up|down --confirm]';
    protected $options     = ['--confirm' => 'Needed with "down", which can delete data.'];

    /**
     * To run on the owner account, because "php spark migrate -g" still keeps its history on the application account
     */
    public function run(array $params): int
    {
        $direction = $params[0] ?? 'up';
        $isKnown   = $direction === 'up' || ($direction === 'down' && CLI::getOption('confirm') !== null);

        // To refuse anything unclear
        if (! $isKnown)
        {
            CLI::error('Use "up", or "down --confirm".');

            return EXIT_ERROR;
        }

        // To report a failed change in one line
        try
        {
            $runner = new MigrationRunner(config(Migrations::class), 'owner');
            $runner->setSilent(false)->setNamespace(null);
            $isDone = $direction === 'up' ? $runner->latest() : $runner->regress(-1);
        }
        catch (Throwable $exception)
        {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }

        // To print what was applied or reversed
        foreach ($runner->getCliMessages() as $message)
        {
            CLI::write($message);
        }

        CLI::write($isDone ? 'Database changes finished.' : 'Database changes failed.');

        return $isDone ? EXIT_SUCCESS : EXIT_ERROR;
    }
}
