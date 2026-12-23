<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Refuses every route that is not public or explicitly permitted.
 */

namespace Nox\Core\Shared\Authorization;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class RouteGuard implements FilterInterface
{
    /**
     * To check the access rule of the matched route
     *
     * @param list<string>|null $arguments
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $options = service('router')->getMatchedRouteOptions() ?? [];

        // To let everyone reach a route that is public on purpose
        if (($options['is_public'] ?? false) === true)
        {
            return null;
        }

        $permission = $options['permission'] ?? null;

        // To refuse a route without an access rule
        if (! is_string($permission) || $permission === '')
        {
            throw AccessDeniedException::ForUndeclaredRoute($request->getUri()->getPath());
        }

        // To record a refused attempt before stopping it
        if (! service('authorization')->IsAllowed($permission))
        {
            service('audit')->Record(strtok($permission, '.'), 'access.denied', 'permission', $permission, outcome: 'denied');

            throw AccessDeniedException::ForPermission($permission);
        }

        return null;
    }

    /**
     * To leave the response unchanged
     *
     * @param list<string>|null $arguments
     */
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }
}
