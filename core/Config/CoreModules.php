<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Lists the modules that belong to the core.
 */

namespace Nox\Core\Config;

use CodeIgniter\Config\BaseConfig;
use Nox\Core\Foundation\Modules\ModuleManifest;
use Nox\Core\Modules\SystemParameters\Manifest as SystemParametersManifest;

abstract class CoreModules extends BaseConfig
{
    private const CORE_MANIFESTS = [
        SystemParametersManifest::class,
    ];

    /**
     * Manifest classes of the project's own modules.
     *
     * @var list<class-string<ModuleManifest>>
     */
    public array $modules = [];

    /**
     * Project defaults that replace module defaults. Keys are "module.code".
     *
     * @var array<string, bool|int|string>
     */
    public array $settingOverrides = [];

    /**
     * To return the core manifests followed by the project's own
     *
     * @return list<class-string<ModuleManifest>>
     */
    public function GetManifestClasses(): array
    {
        return [...self::CORE_MANIFESTS, ...$this->modules];
    }
}
