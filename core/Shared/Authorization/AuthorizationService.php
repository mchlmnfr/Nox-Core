<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Decides whether the signed-in user holds a permission.
 */

namespace Nox\Core\Shared\Authorization;

use CodeIgniter\Database\BaseConnection;
use Nox\Core\Shared\RequestContext;

final class AuthorizationService
{
    /**
     * @var array<int, list<string>>
     */
    private array $permissions = [];

    /**
     * To receive the connection and the details of the current request
     *
     * @param BaseConnection<mixed, mixed> $connection
     */
    public function __construct(private readonly BaseConnection $connection, private readonly RequestContext $context)
    {
    }

    /**
     * To return the signed-in user, or null
     */
    public function GetUserId(): ?int
    {
        return $this->context->GetUserId();
    }

    /**
     * To say if the signed-in user holds a permission. Anything not granted is denied.
     */
    public function IsAllowed(string $permission): bool
    {
        $userId = $this->context->GetUserId();

        // To deny everyone who is not signed in
        if ($userId === null)
        {
            return false;
        }

        $this->permissions[$userId] ??= $this->LoadPermissions($userId);

        return in_array($permission, $this->permissions[$userId], true);
    }

    /**
     * To stop the current operation when the permission is missing
     */
    public function Require(string $permission): void
    {
        // To refuse the operation
        if (! $this->IsAllowed($permission))
        {
            throw AccessDeniedException::ForPermission($permission);
        }
    }

    /**
     * To load active permissions, through active roles, of enabled modules, for an active user
     *
     * @return list<string>
     */
    private function LoadPermissions(int $userId): array
    {
        $rows = $this->connection->query(
            "SELECT DISTINCT p.code
             FROM core_users u
             JOIN core_user_roles ur ON ur.user_id = u.id
             JOIN core_roles r ON r.id = ur.role_id AND r.is_active AND r.deleted_at IS NULL
             JOIN core_role_permissions rp ON rp.role_id = r.id
             JOIN core_permissions p ON p.id = rp.permission_id AND p.is_active
             JOIN core_modules m ON m.code = p.module_key AND m.is_enabled
             WHERE u.id = ? AND u.status = 'active' AND u.deleted_at IS NULL
             AND (u.locked_until IS NULL OR u.locked_until <= CURRENT_TIMESTAMP)",
            [$userId],
        )->getResultArray();

        return array_column($rows, 'code');
    }
}
