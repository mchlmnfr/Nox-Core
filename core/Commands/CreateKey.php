<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Command that creates the key file for encrypted secrets.
 */

namespace Nox\Core\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Nox\Core\Foundation\Security\SecretBox;
use RuntimeException;

class CreateKey extends BaseCommand
{
    protected $group       = 'NOX Core';
    protected $name        = 'nox:create-key';
    protected $description = 'Creates the key file named in nox.secretKeyFile.';

    /**
     * To create the key file outside the web folder
     */
    public function run(array $params): int
    {
        $path = (string) env('nox.secretKeyFile', '');

        // To ask for the setting first
        if ($path === '')
        {
            CLI::error('Set nox.secretKeyFile in the .env file first.');

            return EXIT_ERROR;
        }

        // To report a file that exists or cannot be written
        try
        {
            SecretBox::CreateKeyFile($path);
        }
        catch (RuntimeException $exception)
        {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }

        CLI::write('Key file created. Back it up separately and let only the web server account read it.');

        return EXIT_SUCCESS;
    }
}
