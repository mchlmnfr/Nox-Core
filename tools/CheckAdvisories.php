<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Fails when a published advisory is neither patched nor banned here.
 */

$composer = getenv('COMPOSER_BINARY');

// To need Composer, which knows the published advisories
if ($composer === false)
{
    fwrite(STDERR, "Run this through Composer: composer check\n");

    exit(1);
}

$output   = (string) shell_exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($composer) . ' audit --locked --format=json');
$report   = json_decode($output, true);
$register = json_decode((string) file_get_contents(__DIR__ . '/advisories.json'), true, 4, JSON_THROW_ON_ERROR);
$unknown  = [];
$count    = 0;

// To avoid reading a failed audit as a clean one
if (! is_array($report) || ! array_key_exists('advisories', $report))
{
    fwrite(STDERR, "Composer could not load the advisories.\n");

    exit(1);
}

// To look at each affected package
foreach ($report['advisories'] as $package => $advisories)
{
    // To match each advisory with the register
    foreach ($advisories as $advisory)
    {
        $count++;
        $code = basename((string) $advisory['link']);

        // To collect advisories nobody has handled yet
        if (! isset($register[$code]))
        {
            $unknown[] = "{$package}: {$advisory['title']} {$advisory['link']}";
        }
    }
}

// To report the new advisories
if ($unknown !== [])
{
    fwrite(STDERR, "New advisories need a decision:\n  " . implode("\n  ", $unknown) . "\n");

    exit(1);
}

echo "{$count} published advisories, all patched or banned.\n";
