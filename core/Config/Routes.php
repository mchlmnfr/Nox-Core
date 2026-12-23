<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Registers the core routes and those of enabled modules.
 */

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', '\Nox\Core\Controllers\StatusController::Index', ['is_public' => true]);
$routes->get('health', '\Nox\Core\Controllers\StatusController::Health', ['is_public' => true]);

// To keep the health check reachable when the database is down or not installed yet
try
{
    service('moduleRegistry')->RegisterRoutes($routes);
}
catch (Throwable $exception)
{
    log_message('critical', 'Module routes are not loaded: {message}', ['message' => $exception->getMessage()]);
}
