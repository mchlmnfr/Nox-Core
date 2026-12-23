<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Finds banned framework features and breaches of the coding standard.
 */

const BANNED = [
    'View parser'                    => '/\bView\\\\Parser\b|service\(\s*[\'"]parser[\'"]|Services::parser\(|->renderString\(/i',
    'deleteBatch()'                  => '/->deleteBatch\(/i',
    'File sessions'                  => '/Session\\\\Handlers\\\\FileHandler|\$driver\s*=\s*FileHandler::class/i',
    'auto_link()'                    => '/\bauto_link\(/i',
    'Auto Routing'                   => '/\$autoRoute\s*=\s*true|setAutoRoute\(\s*true/i',
    'Filters limited to HTTP methods' => '/public\s+array\s+\$methods\s*=\s*\[\s*[^\]\s]/i',
    'Inline style'                   => '/<style\b|<[^>]+\sstyle\s*=/i',
    'Global variable'                => '/^\s*global\s+\$/mi',
];

// Names fixed by PHP, CodeIgniter or PHPUnit are exempt from Pascal Case
const FIXED_NAMES = ['run', 'up', 'down', 'before', 'after', 'setUp', 'tearDown', 'doReplace', 'handle', 'is_uploaded_file', 'move_uploaded_file'];

/**
 * To list the PHP files of the given folders
 *
 * @param list<string> $folders
 *
 * @return list<string>
 */
function FindFiles(array $folders): array
{
    $files = [];

    // To walk through each folder
    foreach ($folders as $folder)
    {
        // To keep only PHP files
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder, FilesystemIterator::SKIP_DOTS)) as $file)
        {
            // To skip other file types
            if ($file->getExtension() === 'php')
            {
                $files[] = str_replace('\\', '/', $file->getPathname());
            }
        }
    }

    return $files;
}

/**
 * To find banned features outside comments
 *
 * @return list<string>
 */
function FindBanned(string $path, string $code): array
{
    $problems = [];
    $plain    = '';

    // To leave comments out
    foreach (token_get_all($code) as $token)
    {
        $plain .= is_array($token) ? (in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true) ? ' ' : $token[1]) : $token;
    }

    // To try each banned pattern
    foreach (BANNED as $name => $pattern)
    {
        // To report a match
        if (preg_match($pattern, $plain) === 1)
        {
            $problems[] = "{$path}: {$name} is not allowed";
        }
    }

    return $problems;
}

/**
 * To check comments, braces and function names
 *
 * @return list<string>
 */
function FindStyleProblems(string $path, string $code): array
{
    $problems = [];
    $blocks   = [T_IF, T_ELSE, T_ELSEIF, T_FOR, T_FOREACH, T_WHILE, T_SWITCH, T_TRY, T_CATCH, T_FINALLY, T_DO];
    $lines    = explode("\n", $code);
    $tokens   = token_get_all($code);

    // To need a purpose at the start of each file
    if (! str_contains(substr($code, 0, 400), 'Purpose:'))
    {
        $problems[] = "{$path}:1 has no purpose comment";
    }

    // To look at each token
    foreach ($tokens as $index => $token)
    {
        // To skip plain characters
        if (! is_array($token))
        {
            continue;
        }

        [$type, $text, $line] = $token;
        $before               = trim($lines[$line - 2] ?? '');

        // To check a named function, or else a control block
        if ($type === T_FUNCTION && is_array($tokens[$index + 2] ?? null) && $tokens[$index + 2][0] === T_STRING)
        {
            $name = $tokens[$index + 2][1];

            // To allow Pascal Case, names fixed by others and test methods
            if (preg_match('/\A[A-Z][A-Za-z0-9]*\z|\A__|\Atest[A-Z]/', $name) !== 1 && ! in_array($name, FIXED_NAMES, true) && ! str_ends_with($path, 'Config/Services.php'))
            {
                $problems[] = "{$path}:{$line} {$name}() is not in Pascal Case";
            }

            // To need a comment above the function
            if (! str_ends_with($before, '*/') && ! str_starts_with($before, '#['))
            {
                $problems[] = "{$path}:{$line} {$name}() has no comment";
            }
        }
        elseif (in_array($type, $blocks, true) && str_starts_with(trim($lines[$line - 1]), $text))
        {
            // To need a comment above a block, or as its first line after "}"
            if (! str_starts_with($before, '//') && $before !== '}')
            {
                $problems[] = "{$path}:{$line} {$text} has no comment";
            }

            // To keep the opening brace on its own line
            if (preg_match('/\)\s*\{\s*$|^\s*(else|try|finally|do)\s*\{/', $lines[$line - 1]) === 1)
            {
                $problems[] = "{$path}:{$line} brace is not on its own line";
            }
        }
    }

    return $problems;
}

chdir(dirname(__DIR__));
$problems = [];

// To check every file for banned features
foreach (FindFiles(['app', 'core', 'modules', 'public']) as $path)
{
    // To leave out the framework's own developer error page
    if (! str_ends_with($path, 'error_exception.php'))
    {
        $problems = [...$problems, ...FindBanned($path, (string) file_get_contents($path))];
    }
}

// To check our own code against the coding standard
foreach (FindFiles(['core', 'modules', 'tests', 'tools']) as $path)
{
    // To leave out page templates
    if (! str_contains($path, '/Views/'))
    {
        $problems = [...$problems, ...FindStyleProblems($path, (string) file_get_contents($path))];
    }
}

// To report the result
if ($problems !== [])
{
    fwrite(STDERR, implode("\n", $problems) . "\n");

    exit(1);
}

echo "No banned features and no coding standard problems found.\n";
