<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Command that installs, enables, disables and lists modules.
 */

namespace Nox\Core\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Nox\Core\Foundation\Modules\ModuleRegistry;
use Throwable;

class Modules extends BaseCommand
{
    protected $group       = 'NOX Core';
    protected $name        = 'nox:modules';
    protected $description = 'Lists modules, or installs, enables or disables one.';
    protected $usage       = 'nox:modules [list|install|enable|disable] [module key]';

    /**
     * To run the chosen action. "install" without a key installs every module.
     */
    public function run(array $params): int
    {
        $action    = $params[0] ?? 'list';
        $moduleKey = $params[1] ?? '';

        // To report any refused action in one line
        try
        {
            $this->RunAction(service('moduleRegistry'), $action, $moduleKey);
        }
        catch (Throwable $exception)
        {
            CLI::error($exception->getMessage());

            return EXIT_ERROR;
        }

        return EXIT_SUCCESS;
    }

    /**
     * To pass the action to the registry and show the result
     */
    private function RunAction(ModuleRegistry $registry, string $action, string $moduleKey): void
    {
        // To pick the registry operation
        if ($action === 'install')
        {
            // To install one module or all of them
            foreach ($moduleKey === '' ? array_keys($registry->GetAll()) : [$moduleKey] as $key)
            {
                $registry->Install($key);
            }
        }
        elseif ($action === 'enable')
        {
            $registry->Enable($moduleKey);
        }
        elseif ($action === 'disable')
        {
            $registry->Disable($moduleKey);
        }
        elseif ($action !== 'list')
        {
            throw new \InvalidArgumentException('Use list, install, enable or disable.');
        }

        $states = $registry->GetStates();

        // To show the state of each module
        foreach ($registry->GetAll() as $key => $manifest)
        {
            $state = array_key_exists($key, $states) ? ($states[$key] ? 'enabled' : 'disabled') : 'not installed';
            CLI::write("{$key} {$manifest->GetVersion()} {$state}");
        }
    }
}
