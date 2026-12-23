<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Stops an installation whose framework does not contain every ported security fix.
 */

$folder   = dirname(__DIR__) . '/vendor/codeigniter4/framework/';
$expected = json_decode((string) file_get_contents(__DIR__ . '/patched-files.json'), true, 4, JSON_THROW_ON_ERROR);
$wrong    = [];

// To compare each patched file, whatever its line endings are
foreach ($expected as $path => $hash)
{
    $content = is_file($folder . $path) ? str_replace("\r\n", "\n", (string) file_get_contents($folder . $path)) : '';

    // To collect files that differ
    if (hash('sha256', $content) !== $hash)
    {
        $wrong[] = $path;
    }
}

// To fail the installation
if ($wrong !== [])
{
    fwrite(STDERR, "The framework is NOT secured. These files lack the ported fixes:\n  " . implode("\n  ", $wrong) . "\n");
    fwrite(STDERR, "Check that Git is installed and Composer plugins are allowed, delete the vendor folder and run composer install again.\n");

    exit(1);
}

echo 'All ' . count($expected) . " patched framework files are in place.\n";
