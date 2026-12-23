<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Reads and saves declared settings.
 */

namespace Nox\Core\Foundation\Settings;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use Nox\Core\Foundation\Modules\ModuleRegistry;
use Nox\Core\Shared\Audit\AuditService;
use Nox\Core\Shared\Authorization\AuthorizationService;

final class SettingsService
{
    /**
     * @var array<string, bool|int|string>|null
     */
    private ?array $savedValues = null;

    /**
     * To receive the services this class works with
     *
     * @param BaseConnection<mixed, mixed>   $connection
     * @param array<string, bool|int|string> $projectOverrides Keys are "module.code"
     */
    public function __construct(
        private readonly BaseConnection $connection,
        private readonly ModuleRegistry $registry,
        private readonly AuditService $audit,
        private readonly AuthorizationService $authorization,
        private readonly array $projectOverrides,
    ) {
    }

    /**
     * To return a value: saved first, then the project override, then the module default
     */
    public function Get(string $moduleKey, string $code): bool|int|string
    {
        $definition = $this->FindDefinition($moduleKey, $code);
        $key        = "{$moduleKey}.{$code}";
        $saved      = $this->LoadSaved();

        // To try each source in order and skip a value that breaks the rules
        foreach ([$saved, $this->projectOverrides] as $source)
        {
            // To use the first valid value
            if (array_key_exists($key, $source) && $definition->FindProblem($source[$key]) === null)
            {
                return $source[$key];
            }
        }

        return $definition->default;
    }

    /**
     * To save a value for the signed-in user, together with its audit entry
     */
    public function Save(string $moduleKey, string $code, bool|int|string $value): void
    {
        $definition = $this->FindDefinition($moduleKey, $code);
        $problem    = $definition->FindProblem($value);

        // To refuse an invalid value
        if ($problem !== null)
        {
            throw new InvalidArgumentException($problem);
        }

        $this->authorization->Require($definition->permission);

        $oldValue = $this->Get($moduleKey, $code);
        $now      = gmdate('Y-m-d H:i:sP');

        // To store the value and its audit entry together or not at all
        $this->connection->transException(true)->transStart();
        $this->connection->query(
            'INSERT INTO core_settings (module_key, code, value, updated_at, updated_by) VALUES (?, ?, CAST(? AS JSONB), ?, ?)
             ON CONFLICT (module_key, code) DO UPDATE SET value = EXCLUDED.value, updated_at = EXCLUDED.updated_at, updated_by = EXCLUDED.updated_by',
            [$moduleKey, $code, json_encode($value, JSON_THROW_ON_ERROR), $now, $this->authorization->GetUserId()],
        );
        $this->audit->Record($moduleKey, 'setting.update', 'setting', "{$moduleKey}.{$code}", [$code => $oldValue], [$code => $value]);
        $this->connection->transComplete();

        $this->savedValues = null;
    }

    /**
     * To find a declared setting and refuse any other
     */
    private function FindDefinition(string $moduleKey, string $code): SettingDefinition
    {
        // To compare each declared setting of the module
        foreach ($this->registry->Get($moduleKey)->GetSettings() as $definition)
        {
            // To return the matching declaration
            if ($definition->code === $code)
            {
                return $definition;
            }
        }

        throw new InvalidArgumentException("Setting {$moduleKey}.{$code} is not declared.");
    }

    /**
     * To load the saved values once per request
     *
     * @return array<string, bool|int|string>
     */
    private function LoadSaved(): array
    {
        // To reuse values that are already loaded
        if ($this->savedValues !== null)
        {
            return $this->savedValues;
        }

        $values = [];

        // To decode each stored value
        foreach ($this->connection->table('core_settings')->select('module_key, code, value')->get()->getResultArray() as $row)
        {
            $values["{$row['module_key']}.{$row['code']}"] = json_decode($row['value'], true, 8, JSON_THROW_ON_ERROR);
        }

        return $this->savedValues = $values;
    }
}
