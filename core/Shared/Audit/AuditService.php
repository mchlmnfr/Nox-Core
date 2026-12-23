<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Writes audit entries with secrets masked.
 */

namespace Nox\Core\Shared\Audit;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use Nox\Core\Shared\RequestContext;

final class AuditService
{
    public const MASK = '[masked]';
    public const OUTCOMES = ['success', 'failure', 'denied'];

    private const SENSITIVE_PATTERN = '/password|passwd|secret|token|api_?key|private_?key|credential|authorization|cookie|recovery_?code|otp/i';

    /**
     * To receive the connection and the details of the current request
     *
     * @param BaseConnection<mixed, mixed> $connection
     */
    public function __construct(private readonly BaseConnection $connection, private readonly RequestContext $context)
    {
    }

    /**
     * To add one entry to the audit log
     *
     * @param array<string, mixed> $oldValues
     * @param array<string, mixed> $newValues
     */
    public function Record(
        string $moduleKey,
        string $action,
        ?string $recordType = null,
        ?string $recordId = null,
        array $oldValues = [],
        array $newValues = [],
        string $outcome = 'success',
    ): void {
        // To refuse an outcome the log does not know
        if (! in_array($outcome, self::OUTCOMES, true))
        {
            throw new InvalidArgumentException('Unknown audit outcome.');
        }

        $this->connection->table('core_audit_logs')->insert([
            'request_id'    => $this->context->GetRequestId(),
            'actor_user_id' => $this->context->GetUserId(),
            'actor_label'   => $this->context->GetUserLabel(),
            'module_key'    => $moduleKey,
            'action'        => $action,
            'record_type'   => $recordType,
            'record_id'     => $recordId,
            'old_values'    => $oldValues === [] ? null : json_encode($this->MaskSecrets($oldValues), JSON_THROW_ON_ERROR),
            'new_values'    => $newValues === [] ? null : json_encode($this->MaskSecrets($newValues), JSON_THROW_ON_ERROR),
            'outcome'       => $outcome,
            'ip_address'    => $this->context->GetIpAddress(),
        ]);
    }

    /**
     * To hide the value of every sensitive field, at any depth
     *
     * @param array<array-key, mixed> $values
     *
     * @return array<array-key, mixed>
     */
    public function MaskSecrets(array $values): array
    {
        // To check each field by name
        foreach ($values as $name => $value)
        {
            // To mask a sensitive field, or look inside a nested one
            if (is_string($name) && preg_match(self::SENSITIVE_PATTERN, $name) === 1)
            {
                $values[$name] = self::MASK;
            }
            elseif (is_array($value))
            {
                $values[$name] = $this->MaskSecrets($value);
            }
        }

        return $values;
    }
}
