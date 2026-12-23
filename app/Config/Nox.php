<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Adds the modules and default settings of this project.
 */

namespace Config;

use Nox\Core\Config\CoreModules;

class Nox extends CoreModules
{
    public array $modules = [];

    public array $settingOverrides = [];
}
