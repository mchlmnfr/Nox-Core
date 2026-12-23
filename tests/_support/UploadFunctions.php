<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Lets tests move a file that did not arrive over HTTP.
 */

namespace CodeIgniter\HTTP\Files;

/**
 * To accept any existing file as an upload
 */
function is_uploaded_file(string $path): bool
{
    return is_file($path);
}

/**
 * To move the file like PHP does for an upload
 */
function move_uploaded_file(string $from, string $to): bool
{
    return rename($from, $to);
}
