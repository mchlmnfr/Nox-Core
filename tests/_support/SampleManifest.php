<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: A small business module that tests install and remove.
 */

namespace Nox\Tests\_support;

use CodeIgniter\Router\RouteCollection;
use Nox\Core\Foundation\Modules\ModuleManifest;
use Nox\Core\Foundation\Settings\SettingDefinition;

final class SampleManifest extends ModuleManifest
{
    /**
     * To allow tests to change the key, the needed modules and the permissions
     *
     * @param list<string> $dependencies
     */
    public function __construct(
        private readonly string $key = 'sample',
        private readonly array $dependencies = [],
        private readonly string $permission = 'sample.record.view',
    ) {
    }

    /**
     * To return the module key
     */
    public function GetKey(): string
    {
        return $this->key;
    }

    /**
     * To return the display name
     */
    public function GetName(): string
    {
        return 'Sample';
    }

    /**
     * To return the module version
     */
    public function GetVersion(): string
    {
        return '1.0.0';
    }

    /**
     * To return the needed modules
     */
    public function GetDependencies(): array
    {
        return $this->dependencies;
    }

    /**
     * To declare one permission
     */
    public function GetPermissions(): array
    {
        return [['code' => $this->permission, 'group' => 'Records', 'name' => 'View records', 'isSensitive' => false]];
    }

    /**
     * To declare one setting
     */
    public function GetSettings(): array
    {
        return [new SettingDefinition('page_size', 'Page size', 'integer', 25, $this->permission, 10, 100)];
    }

    /**
     * To add one protected route
     */
    public function RegisterRoutes(RouteCollection $routes): void
    {
        $routes->get('sample', '\Nox\Core\Controllers\StatusController::Index', ['permission' => $this->permission]);
    }
}
