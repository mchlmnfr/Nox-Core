<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Prepares a local trial: database, schema owner, key file and .env. Never use it on a server.
 */

use Nox\Core\Foundation\Security\SecretBox;

const DATABASE_NAME = 'nox_core';

$root = dirname(__DIR__);

require $root . '/vendor/autoload.php';

require $root . '/vendor/codeigniter4/framework/system/Common.php';

/**
 * To ask a question and return the answer, or the default when it is empty
 */
function Ask(string $question, string $default = ''): string
{
    echo $question . ($default === '' ? ': ' : " [{$default}]: ");
    $answer = rtrim((string) fgets(STDIN), "\r\n");

    return $answer === '' ? $default : $answer;
}

/**
 * To show a problem and stop
 */
function Stop(string $message): never
{
    fwrite(STDERR, "\n{$message}\n");

    exit(1);
}

/**
 * To connect to PostgreSQL, or return null
 */
function Connect(string $host, string $port, string $user, string $password, string $database): ?PgSql\Connection
{
    $parts = ['host' => $host, 'port' => $port, 'user' => $user, 'password' => $password, 'dbname' => $database, 'connect_timeout' => '5'];
    $text  = '';

    // To quote each value, so that a password may hold any character
    foreach ($parts as $name => $value)
    {
        $text .= $name . "='" . addcslashes($value, "'\\") . "' ";
    }

    $connection = @pg_connect($text, PGSQL_CONNECT_FORCE_NEW);

    return $connection === false ? null : $connection;
}

// To protect an existing setup
if (is_file($root . '/.env'))
{
    Stop('A .env file already exists, so nothing was changed.');
}

echo "This prepares a local trial of NOX Core. PostgreSQL must be installed and running.\n";
echo "The PostgreSQL administrator password is used once and not stored. It shows while you type.\n\n";

$host     = Ask('PostgreSQL server', 'localhost');
$port     = Ask('PostgreSQL port', '5432');
$user     = Ask('Administrator name', 'postgres');
$password = Ask('Administrator password');
$admin    = Connect($host, $port, $user, $password, 'postgres') ?? Stop('Cannot connect to PostgreSQL. Check that it runs and that the password is right.');

// To need full rights before anything is created
if (pg_fetch_result(pg_query($admin, "SELECT current_setting('is_superuser')"), 0, 0) !== 'on')
{
    Stop("{$user} is not a PostgreSQL superuser, so nothing was changed. Start again and use the postgres account.");
}

// To leave an existing database or account alone
if (pg_num_rows(pg_query_params($admin, 'SELECT datname FROM pg_database WHERE datname = $1', [DATABASE_NAME])) > 0)
{
    Stop('A database named ' . DATABASE_NAME . ' already exists, so nothing was changed.');
}

// To stop for an account left by another installation
if (pg_num_rows(pg_query($admin, "SELECT rolname FROM pg_roles WHERE rolname IN ('nox_core_owner', 'nox_core_app')")) > 0)
{
    Stop('A PostgreSQL account named nox_core_owner or nox_core_app already exists, so nothing was changed.');
}

// To create the database
if (@pg_query($admin, 'CREATE DATABASE ' . DATABASE_NAME) === false)
{
    Stop('The database cannot be created: ' . pg_last_error($admin));
}

$ownerPassword = bin2hex(random_bytes(24));
$database      = Connect($host, $port, $user, $password, DATABASE_NAME) ?? Stop('The new database cannot be opened.');
$script        = (string) file_get_contents($root . '/core/Database/Scripts/setup_1_owner_and_schema.sql');

// To create the accounts and the schema in one step
if (@pg_query($database, $script . "\nALTER ROLE nox_core_owner PASSWORD '{$ownerPassword}';") === false)
{
    $problem = pg_last_error($database);
    pg_close($database);
    pg_query($admin, 'DROP DATABASE ' . DATABASE_NAME);
    Stop('The schema cannot be created: ' . $problem);
}

$home      = getenv('LOCALAPPDATA') ?: (getenv('HOME') ?: sys_get_temp_dir());
$keyFolder = str_replace('\\', '/', $home) . '/NoxCore';

// To keep the key outside the project folder
if (! is_dir($keyFolder) && ! mkdir($keyFolder, 0700, true))
{
    Stop('The key folder cannot be created: ' . $keyFolder);
}

$keyPath = $keyFolder . '/nox-' . bin2hex(random_bytes(4)) . '.key';
SecretBox::CreateKeyFile($keyPath);
$_ENV['nox.secretKeyFile'] = $keyPath;
$secret                    = SecretBox::Conceal($ownerPassword);
$lines                     = [
    '# NOX Core',
    '# Purpose: Local trial settings, written by tools/SetupLocal.php. Do not use them on a server.',
    '# Both connections use the schema owner here, because the restricted account needs approved rights.',
    '',
    'CI_ENVIRONMENT = development',
    "app.baseURL = 'http://localhost:8080/'",
    "nox.secretKeyFile = '{$keyPath}'",
];

// To write the same account for the application and for database changes
foreach (['default', 'owner'] as $group)
{
    $lines[] = '';
    $lines[] = "database.{$group}.hostname = '{$host}'";
    $lines[] = "database.{$group}.port = {$port}";
    $lines[] = "database.{$group}.database = " . DATABASE_NAME;
    $lines[] = "database.{$group}.username = nox_core_owner";
    $lines[] = "database.{$group}.password = '{$secret}'";
}

// To save the settings
if (file_put_contents($root . '/.env', implode("\n", $lines) . "\n") === false)
{
    Stop('The .env file cannot be written.');
}

echo "\nDatabase and settings are ready.\n";
