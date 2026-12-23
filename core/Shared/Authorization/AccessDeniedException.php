<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Reports a refused operation as HTTP 403.
 */

namespace Nox\Core\Shared\Authorization;

use CodeIgniter\Exceptions\HTTPExceptionInterface;
use RuntimeException;

final class AccessDeniedException extends RuntimeException implements HTTPExceptionInterface
{
    /**
     * To create the exception for a missing permission
     */
    public static function ForPermission(string $permission): self
    {
        return new self("Permission {$permission} is missing.", 403);
    }

    /**
     * To create the exception for a route that declares no access rule
     */
    public static function ForUndeclaredRoute(string $path): self
    {
        return new self("Route {$path} declares neither a permission nor public access.", 403);
    }
}
