<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Finds, installs, enables and disables modules.
 */

namespace Nox\Core\Foundation\Modules;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Router\RouteCollection;
use InvalidArgumentException;
use Nox\Core\Shared\Audit\AuditService;
use Nox\Core\Version;
use RuntimeException;

final class ModuleRegistry
{
    /**
     * @var array<string, ModuleManifest>
     */
    private array $manifests = [];

    /**
     * To check and keep the manifests of the application
     *
     * @param BaseConnection<mixed, mixed> $connection
     * @param list<ModuleManifest>         $manifests
     */
    public function __construct(private readonly BaseConnection $connection, private readonly AuditService $audit, array $manifests)
    {
        // To register each manifest under its key
        foreach ($manifests as $manifest)
        {
            $this->CheckManifest($manifest);
            $this->manifests[$manifest->GetKey()] = $manifest;
        }
    }

    /**
     * To return one manifest
     */
    public function Get(string $moduleKey): ModuleManifest
    {
        return $this->manifests[$moduleKey] ?? throw new InvalidArgumentException("Module {$moduleKey} does not exist.");
    }

    /**
     * To return every manifest by key
     *
     * @return array<string, ModuleManifest>
     */
    public function GetAll(): array
    {
        return $this->manifests;
    }

    /**
     * To return the stored state of installed modules
     *
     * @return array<string, bool> True when the module is enabled
     */
    public function GetStates(): array
    {
        $states = [];

        // To turn each PostgreSQL boolean into a PHP boolean
        foreach ($this->connection->table('core_modules')->select('code, is_enabled')->get()->getResultArray() as $row)
        {
            $states[$row['code']] = $row['is_enabled'] === 't' || $row['is_enabled'] === true;
        }

        return $states;
    }

    /**
     * To install or upgrade a module. No role receives its permissions automatically.
     */
    public function Install(string $moduleKey): void
    {
        $manifest   = $this->Get($moduleKey);
        $states     = $this->GetStates();
        $isEnabled  = $manifest->IsCore() || ($states[$moduleKey] ?? false);

        $this->connection->transException(true)->transStart();
        $this->connection->query(
            'INSERT INTO core_modules (code, name, description, version, is_core, is_enabled) VALUES (?, ?, ?, ?, ?, ?)
             ON CONFLICT (code) DO UPDATE SET name = EXCLUDED.name, description = EXCLUDED.description,
             version = EXCLUDED.version, is_core = EXCLUDED.is_core, is_enabled = EXCLUDED.is_enabled, updated_at = CURRENT_TIMESTAMP',
            [$moduleKey, $manifest->GetName(), $manifest->GetDescription(), $manifest->GetVersion(), $manifest->IsCore(), $isEnabled],
        );
        $this->SynchronizePermissions($manifest);
        $this->audit->Record($moduleKey, 'module.install', 'module', $moduleKey, [], ['version' => $manifest->GetVersion()]);
        $this->connection->transComplete();
    }

    /**
     * To enable an installed module after its dependencies
     */
    public function Enable(string $moduleKey): void
    {
        $states = $this->GetStates();

        // To check that every dependency is enabled
        foreach ($this->Get($moduleKey)->GetDependencies() as $dependency)
        {
            // To stop at the first missing dependency
            if (! ($states[$dependency] ?? false))
            {
                throw new RuntimeException("Module {$moduleKey} needs module {$dependency} to be enabled first.");
            }
        }

        $this->ChangeState($moduleKey, true, $states);
    }

    /**
     * To disable a business module and keep its data
     */
    public function Disable(string $moduleKey): void
    {
        $states = $this->GetStates();

        // To keep core modules on
        if ($this->Get($moduleKey)->IsCore())
        {
            throw new RuntimeException('A core module cannot be disabled.');
        }

        // To check that no enabled module depends on this one
        foreach ($this->manifests as $key => $manifest)
        {
            // To stop at the first dependent module
            if (($states[$key] ?? false) && in_array($moduleKey, $manifest->GetDependencies(), true))
            {
                throw new RuntimeException("Module {$key} depends on module {$moduleKey}.");
            }
        }

        $this->ChangeState($moduleKey, false, $states);
    }

    /**
     * To add the routes of enabled modules only
     */
    public function RegisterRoutes(RouteCollection $routes): void
    {
        // To visit each enabled module that is still present in the code
        foreach (array_keys(array_filter($this->GetStates())) as $moduleKey)
        {
            // To skip a module whose files were removed
            if (isset($this->manifests[$moduleKey]))
            {
                $this->manifests[$moduleKey]->RegisterRoutes($routes);
            }
        }
    }

    /**
     * To store a new state with its audit entry
     *
     * @param array<string, bool> $states
     */
    private function ChangeState(string $moduleKey, bool $isEnabled, array $states): void
    {
        // To refuse a module that is not installed
        if (! array_key_exists($moduleKey, $states))
        {
            throw new RuntimeException("Module {$moduleKey} is not installed.");
        }

        $this->connection->transException(true)->transStart();
        $this->connection->query(
            'UPDATE core_modules SET is_enabled = ?, updated_at = CURRENT_TIMESTAMP WHERE code = ?',
            [$isEnabled, $moduleKey],
        );
        $this->audit->Record(
            $moduleKey,
            $isEnabled ? 'module.enable' : 'module.disable',
            'module',
            $moduleKey,
            ['is_enabled' => $states[$moduleKey]],
            ['is_enabled' => $isEnabled],
        );
        $this->connection->transComplete();
    }

    /**
     * To store declared permissions and deactivate those no longer declared
     */
    private function SynchronizePermissions(ModuleManifest $manifest): void
    {
        $moduleKey = $manifest->GetKey();

        $this->connection->query('UPDATE core_permissions SET is_active = FALSE WHERE module_key = ?', [$moduleKey]);

        // To add or refresh each declared permission
        foreach ($manifest->GetPermissions() as $permission)
        {
            $this->connection->query(
                'INSERT INTO core_permission_groups (module_key, name) VALUES (?, ?) ON CONFLICT (module_key, name) DO NOTHING',
                [$moduleKey, $permission['group']],
            );
            $this->connection->query(
                'INSERT INTO core_permissions (module_key, group_id, code, action, name, is_sensitive, is_active)
                 SELECT ?, id, ?, ?, ?, ?, TRUE FROM core_permission_groups WHERE module_key = ? AND name = ?
                 ON CONFLICT (code) DO UPDATE SET group_id = EXCLUDED.group_id, name = EXCLUDED.name,
                 is_sensitive = EXCLUDED.is_sensitive, is_active = TRUE',
                [
                    $moduleKey,
                    $permission['code'],
                    substr((string) strrchr($permission['code'], '.'), 1),
                    $permission['name'],
                    $permission['isSensitive'],
                    $moduleKey,
                    $permission['group'],
                ],
            );
        }
    }

    /**
     * To refuse a manifest that breaks the module rules
     */
    private function CheckManifest(ModuleManifest $manifest): void
    {
        $key = $manifest->GetKey();

        // To check the key and keep it unique
        if (preg_match('/\A[a-z][a-z0-9_]{0,49}\z/', $key) !== 1 || isset($this->manifests[$key]))
        {
            throw new InvalidArgumentException("Module key \"{$key}\" is invalid or used twice.");
        }

        // To check the version format
        if (preg_match('/\A\d+\.\d+\.\d+\z/', $manifest->GetVersion()) !== 1)
        {
            throw new InvalidArgumentException("Module {$key} needs a version such as 1.0.0.");
        }

        // To check that this core is recent enough
        if (version_compare(Version::NUMBER, $manifest->GetRequiredCoreVersion(), '<'))
        {
            throw new InvalidArgumentException("Module {$key} needs a newer NOX Core.");
        }

        // To keep every permission inside its own module
        foreach ($manifest->GetPermissions() as $permission)
        {
            // To check the form module.resource.action
            if (preg_match('/\A' . $key . '\.[a-z0-9_]+\.[a-z0-9_]+\z/', $permission['code']) !== 1)
            {
                throw new InvalidArgumentException("Permission \"{$permission['code']}\" does not belong to module {$key}.");
            }
        }
    }
}
