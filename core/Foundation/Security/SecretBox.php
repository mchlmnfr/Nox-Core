<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Encrypts and decrypts secrets kept in the environment file.
 */

namespace Nox\Core\Foundation\Security;

use RuntimeException;

final class SecretBox
{
    public const PREFIX = 'enc:';

    /**
     * To encrypt a secret for the environment file
     */
    public static function Conceal(string $plainText): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        return self::PREFIX . base64_encode($nonce . sodium_crypto_secretbox($plainText, $nonce, self::ReadKey()));
    }

    /**
     * To return the plain value of a stored secret
     */
    public static function Reveal(string $storedValue): string
    {
        // To accept an empty value, which means nothing is configured
        if ($storedValue === '')
        {
            return '';
        }

        // To refuse plain secrets in production
        if (! str_starts_with($storedValue, self::PREFIX))
        {
            // To allow plain secrets only while developing or testing
            if (ENVIRONMENT === 'production')
            {
                throw new RuntimeException('A secret in the environment file is not encrypted. Run "php spark nox:encrypt-secret".');
            }

            return $storedValue;
        }

        $payload = base64_decode(substr($storedValue, strlen(self::PREFIX)), true);

        // To reject a damaged value before decrypting it
        if ($payload === false || strlen($payload) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES)
        {
            throw new RuntimeException('An encrypted secret in the environment file is damaged.');
        }

        $nonce     = substr($payload, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $plainText = sodium_crypto_secretbox_open(substr($payload, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $nonce, self::ReadKey());

        // To stop when the key does not match the value
        if ($plainText === false)
        {
            throw new RuntimeException('An encrypted secret cannot be opened with the configured key file.');
        }

        return $plainText;
    }

    /**
     * To create a new key file without replacing an existing one
     */
    public static function CreateKeyFile(string $path): void
    {
        $handle = @fopen($path, 'xb');

        // To protect an existing key, because losing it makes stored secrets unreadable
        if ($handle === false)
        {
            throw new RuntimeException('The key file already exists or its folder is not writable.');
        }

        fwrite($handle, base64_encode(sodium_crypto_secretbox_keygen()));
        fclose($handle);
        chmod($path, 0600);
    }

    /**
     * To read the encryption key from its separate file
     */
    private static function ReadKey(): string
    {
        $path = (string) env('nox.secretKeyFile', '');
        $key  = is_file($path) ? base64_decode(trim((string) file_get_contents($path)), true) : false;

        // To stop when the key is missing or has the wrong size
        if ($key === false || strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES)
        {
            throw new RuntimeException('The file named in nox.secretKeyFile is missing or does not hold a valid key.');
        }

        return $key;
    }
}
