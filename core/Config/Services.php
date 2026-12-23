<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Creates the shared core services.
 */

namespace Nox\Core\Config;

use CodeIgniter\Config\BaseService;
use Config\Nox;
use Nox\Core\Foundation\Modules\ModuleRegistry;
use Nox\Core\Foundation\Settings\SettingsService;
use Nox\Core\Shared\Audit\AuditService;
use Nox\Core\Shared\Authorization\AuthorizationService;
use Nox\Core\Shared\RequestContext;

class Services extends BaseService
{
    /**
     * To create the context of the current request
     */
    public static function requestContext(bool $getShared = true): RequestContext
    {
        // To reuse the shared instance
        if ($getShared)
        {
            return static::getSharedInstance('requestContext');
        }

        return new RequestContext(is_cli() ? null : service('request')->getIPAddress(), is_cli());
    }

    /**
     * To create the audit service
     */
    public static function audit(bool $getShared = true): AuditService
    {
        // To reuse the shared instance
        if ($getShared)
        {
            return static::getSharedInstance('audit');
        }

        return new AuditService(db_connect(), service('requestContext'));
    }

    /**
     * To create the authorization service
     */
    public static function authorization(bool $getShared = true): AuthorizationService
    {
        // To reuse the shared instance
        if ($getShared)
        {
            return static::getSharedInstance('authorization');
        }

        return new AuthorizationService(db_connect(), service('requestContext'));
    }

    /**
     * To create the module registry from the configured manifests
     */
    public static function moduleRegistry(bool $getShared = true): ModuleRegistry
    {
        // To reuse the shared instance
        if ($getShared)
        {
            return static::getSharedInstance('moduleRegistry');
        }

        $manifests = array_map(static fn (string $class) => new $class(), config(Nox::class)->GetManifestClasses());

        return new ModuleRegistry(db_connect(), service('audit'), $manifests);
    }

    /**
     * To create the settings service
     */
    public static function settings(bool $getShared = true): SettingsService
    {
        // To reuse the shared instance
        if ($getShared)
        {
            return static::getSharedInstance('settings');
        }

        return new SettingsService(
            db_connect(),
            service('moduleRegistry'),
            service('audit'),
            service('authorization'),
            config(Nox::class)->settingOverrides,
        );
    }
}
