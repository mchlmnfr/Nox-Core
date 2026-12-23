<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Command that encrypts a secret for the environment file.
 */

namespace Nox\Core\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Nox\Core\Foundation\Security\SecretBox;
use RuntimeException;

class EncryptSecret extends BaseCommand
{
    protected $group       = 'NOX Core';
    protected $name        = 'nox:encrypt-secret';
    protected $description = 'Encrypts a password or other secret for the .env file.';

    /**
     * To read the secret from the keyboard, so that it stays out of the command history
     */
    public function run(array $params): int
    {
        CLI::write('Type the secret and press Enter:');
        $secret = rtrim((string) fgets(STDIN), "\r\n");

        // To refuse an empty secret
        if ($secret === '')
        {
            CLI::error('No secret was entered.');

            return EXIT_ERROR;
        }

        // To report a missing or invalid key file
        try
        {
            CLI::write(SecretBox::Conceal($secret));
        }
        catch (RuntimeException $exception)
        {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }

        return EXIT_SUCCESS;
    }
}
