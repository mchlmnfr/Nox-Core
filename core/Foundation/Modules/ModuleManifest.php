<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Describes what a module adds to the application.
 */

namespace Nox\Core\Foundation\Modules;

use CodeIgniter\Router\RouteCollection;
use Nox\Core\Foundation\Settings\SettingDefinition;

abstract class ModuleManifest
{
    /**
     * To return the module key, in lower case with underscores
     */
    abstract public function GetKey(): string;

    /**
     * To return the display name
     */
    abstract public function GetName(): string;

    /**
     * To return the module version, such as 1.0.0
     */
    abstract public function GetVersion(): string;

    /**
     * To say if the module is part of the core and always enabled
     */
    public function IsCore(): bool
    {
        return false;
    }

    /**
     * To describe the module in one sentence
     */
    public function GetDescription(): string
    {
        return '';
    }

    /**
     * To return the lowest core version the module works with
     */
    public function GetRequiredCoreVersion(): string
    {
        return '0.1.0';
    }

    /**
     * To list the keys of modules that must be enabled first
     *
     * @return list<string>
     */
    public function GetDependencies(): array
    {
        return [];
    }

    /**
     * To list permissions as code, group, name and sensitivity
     *
     * @return list<array{code: string, group: string, name: string, isSensitive: bool}>
     */
    public function GetPermissions(): array
    {
        return [];
    }

    /**
     * To list the settings of the module
     *
     * @return list<SettingDefinition>
     */
    public function GetSettings(): array
    {
        return [];
    }

    /**
     * To add the routes of the module. Each needs a "permission" or "is_public" option.
     */
    public function RegisterRoutes(RouteCollection $routes): void
    {
    }
}
