<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Declares the system parameters module.
 */

namespace Nox\Core\Modules\SystemParameters;

use Nox\Core\Foundation\Modules\ModuleManifest;
use Nox\Core\Foundation\Settings\SettingDefinition;

final class Manifest extends ModuleManifest
{
    /**
     * To return the module key
     */
    public function GetKey(): string
    {
        return 'system';
    }

    /**
     * To return the display name
     */
    public function GetName(): string
    {
        return 'System parameters';
    }

    /**
     * To return the module version
     */
    public function GetVersion(): string
    {
        return '0.1.0';
    }

    /**
     * To mark the module as part of the core
     */
    public function IsCore(): bool
    {
        return true;
    }

    /**
     * To declare who may see and change settings
     */
    public function GetPermissions(): array
    {
        return [
            ['code' => 'system.settings.view', 'group' => 'Settings', 'name' => 'View settings', 'isSensitive' => false],
            ['code' => 'system.settings.update', 'group' => 'Settings', 'name' => 'Change settings', 'isSensitive' => true],
            ['code' => 'system.security.update', 'group' => 'Settings', 'name' => 'Change security settings', 'isSensitive' => true],
        ];
    }

    /**
     * To declare the settings. Security limits are proposals until they are approved.
     */
    public function GetSettings(): array
    {
        $general  = 'system.settings.update';
        $security = 'system.security.update';

        return [
            new SettingDefinition('app_name', 'Application name', 'string', 'NOX Core', $general, 1, 100),
            new SettingDefinition('app_acronym', 'Acronym', 'string', 'NOX', $general, 1, 20),
            new SettingDefinition('organization_name', 'Organization', 'string', 'Your organization', $general, 1, 150),
            new SettingDefinition('theme', 'Theme', 'choice', 'system', $general, choices: ['system', 'light', 'dark']),
            new SettingDefinition('password_min_length', 'Minimum password length', 'integer', 12, $security, 12, 128),
            new SettingDefinition('password_history', 'Remembered passwords', 'integer', 5, $security, 1, 24),
            new SettingDefinition('lockout_attempts', 'Failed attempts before lockout', 'integer', 5, $security, 3, 10),
            new SettingDefinition('lockout_minutes', 'Lockout length in minutes', 'integer', 15, $security, 5, 1440),
            new SettingDefinition('session_idle_minutes', 'Sign out after inactivity in minutes', 'integer', 30, $security, 5, 480),
            new SettingDefinition('is_mfa_required', 'Require two-step verification', 'boolean', false, $security),
        ];
    }
}
