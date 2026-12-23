<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Tests migrations, modules, settings, access and audit on PostgreSQL.
 */

namespace Nox\Tests\Integration;

use CodeIgniter\Config\Factories;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Database\Exceptions\DatabaseException;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\FeatureTestTrait;
use Config\Nox;
use InvalidArgumentException;
use Nox\Core\Foundation\Database\ScriptRunner;
use Nox\Core\Shared\Authorization\AccessDeniedException;
use Nox\Tests\_support\SampleManifest;
use RuntimeException;

final class FoundationDatabaseTest extends CIUnitTestCase
{
    use FeatureTestTrait;

    private BaseConnection $connection;
    private static bool $isMigrated = false;

    /**
     * To start each test with core tables, both modules installed and no changes kept
     */
    protected function setUp(): void
    {
        parent::setUp();
        $config                   = new Nox();
        $config->modules          = [SampleManifest::class];
        $config->settingOverrides = ['system.app_name' => 'Project name', 'system.password_min_length' => 4];
        Factories::injectMock('config', Nox::class, $config);
        $this->resetServices();
        $this->connection = db_connect('tests');

        // To build the tables once
        if (! self::$isMigrated)
        {
            $this->Migrate(true);
            $this->Migrate(false);
            self::$isMigrated = true;
        }

        $this->connection->transBegin();
        service('moduleRegistry')->Install('system');
        service('moduleRegistry')->Install('sample');
    }

    /**
     * To undo everything the test stored
     */
    protected function tearDown(): void
    {
        $this->connection->transRollback();
        $this->connection->resetTransStatus();
        parent::tearDown();
    }

    /**
     * To apply or reverse the core migrations
     */
    private function Migrate(bool $isReverse): void
    {
        $runner = service('migrations', null, $this->connection, false)->setNamespace('Nox\Core')->setSilent(false);
        $isReverse ? $runner->regress(0, 'tests') : $runner->latest('tests');
    }

    /**
     * To return the first value of a query
     *
     * @param list<mixed> $values
     */
    private function FindValue(string $statement, array $values = []): mixed
    {
        return current($this->connection->query($statement, $values)->getRowArray() ?? []);
    }

    /**
     * To create a user with one role and sign them in
     */
    private function SignIn(string $permission): int
    {
        $userId = (int) $this->FindValue(
            "INSERT INTO core_users (login_name, email, first_name, last_name, status)
             VALUES ('sample.user', 'sample.user@example.com', 'Sample', 'User', 'active') RETURNING id",
        );
        $roleId = (int) $this->FindValue("INSERT INTO core_roles (name) VALUES ('Sample role') RETURNING id");
        $this->connection->query('INSERT INTO core_user_roles (user_id, role_id) VALUES (?, ?)', [$userId, $roleId]);
        $this->connection->query(
            'INSERT INTO core_role_permissions (role_id, permission_id) SELECT ?, id FROM core_permissions WHERE code = ?',
            [$roleId, $permission],
        );
        service('requestContext')->SetUser($userId, 'Sample User');

        return $userId;
    }

    /**
     * To check that tables can be created, removed and created again, with a log for each script
     */
    public function testMigrationsApplyReverseAndReapply(): void
    {
        $this->connection->transRollback();
        $count = "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = 'nox_core' AND table_name <> 'core_migrations'";

        $this->assertSame(30, (int) $this->FindValue($count));
        $this->Migrate(true);
        $this->assertSame(0, (int) $this->FindValue($count));
        $this->Migrate(false);
        $this->assertSame(30, (int) $this->FindValue($count));
        $this->assertStringContainsString('COMPLETED', (string) file_get_contents(WRITEPATH . 'logs/sql/20261223000001_create_core_schema.log'));
        $this->connection->transBegin();
    }

    /**
     * To check that a module moves through its states and cannot break another
     */
    public function testModulesFollowTheirRules(): void
    {
        $registry = service('moduleRegistry');

        $this->assertSame(['sample' => false, 'system' => true], $this->SortKeys($registry->GetStates()));
        $registry->Enable('sample');
        $this->assertTrue($registry->GetStates()['sample']);
        $registry->Install('sample');
        $this->assertTrue($registry->GetStates()['sample'], 'Reinstalling must keep the module enabled.');
        $registry->Disable('sample');
        $this->assertFalse($registry->GetStates()['sample']);
        $this->assertSame(0, (int) $this->FindValue('SELECT COUNT(*) FROM core_role_permissions'));

        $this->expectException(RuntimeException::class);
        $registry->Disable('system');
    }

    /**
     * To sort an array by key
     *
     * @param array<string, bool> $values
     *
     * @return array<string, bool>
     */
    private function SortKeys(array $values): array
    {
        ksort($values);

        return $values;
    }

    /**
     * To check the order of setting sources and that an unsafe override is ignored
     */
    public function testSettingsResolveInOrder(): void
    {
        $settings = service('settings');

        $this->assertSame('NOX', $settings->Get('system', 'app_acronym'));
        $this->assertSame('Project name', $settings->Get('system', 'app_name'));
        $this->assertSame(12, $settings->Get('system', 'password_min_length'));

        $this->SignIn('system.settings.update');
        $settings->Save('system', 'app_name', 'Saved name');
        $this->assertSame('Saved name', $settings->Get('system', 'app_name'));
        $row = $this->connection->query("SELECT * FROM core_audit_logs WHERE action = 'setting.update'")->getRowArray();
        $this->assertSame(['app_name' => 'Project name'], json_decode($row['old_values'], true));
        $this->assertSame(['app_name' => 'Saved name'], json_decode($row['new_values'], true));
        $this->assertSame('Sample User', $row['actor_label']);

        $this->expectException(AccessDeniedException::class);
        $settings->Save('system', 'password_min_length', 14);
    }

    /**
     * To check that undeclared settings are refused
     */
    public function testUndeclaredSettingsAreRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        service('settings')->Get('system', 'unknown');
    }

    /**
     * To check that a permission needs an active user, role and module
     */
    public function testPermissionsNeedEveryPartToBeActive(): void
    {
        $userId = $this->SignIn('sample.record.view');
        $this->assertFalse($this->IsAllowed(), 'The module is disabled.');
        service('moduleRegistry')->Enable('sample');
        $this->assertTrue($this->IsAllowed());

        $changes = [
            ["UPDATE core_users SET status = 'inactive' WHERE id = ?", "UPDATE core_users SET status = 'active' WHERE id = ?"],
            ["UPDATE core_users SET locked_until = now() + INTERVAL '1 hour' WHERE id = ?", 'UPDATE core_users SET locked_until = NULL WHERE id = ?'],
            ['UPDATE core_roles SET is_active = FALSE WHERE id IN (SELECT role_id FROM core_user_roles WHERE user_id = ?)',
                'UPDATE core_roles SET is_active = TRUE WHERE id IN (SELECT role_id FROM core_user_roles WHERE user_id = ?)'],
        ];

        // To turn each part off and on again
        foreach ($changes as [$turnOff, $turnOn])
        {
            $this->connection->query($turnOff, [$userId]);
            $this->assertFalse($this->IsAllowed(), $turnOff);
            $this->connection->query($turnOn, [$userId]);
            $this->assertTrue($this->IsAllowed(), $turnOn);
        }
    }

    /**
     * To ask a fresh service, because one request keeps its answer
     */
    private function IsAllowed(): bool
    {
        return service('authorization', false)->IsAllowed('sample.record.view');
    }

    /**
     * To request a page and return its status code
     */
    private function FindStatus(string $path): int
    {
        // To turn a refused request into its status code
        try
        {
            return $this->call('GET', $path)->response()->getStatusCode();
        }
        catch (AccessDeniedException $exception)
        {
            return $exception->getCode();
        }
    }

    /**
     * To check that routes are closed unless they are public or permitted
     */
    public function testRoutesAreClosedByDefault(): void
    {
        $index  = '\Nox\Core\Controllers\StatusController::Index';
        $routes = [
            ['GET', 'open', $index, ['is_public' => true]],
            ['GET', 'forgotten', $index],
            ['GET', 'protected', $index, ['permission' => 'sample.record.view']],
        ];
        $this->withRoutes($routes);

        $this->assertSame(200, $this->FindStatus('open'));
        $this->assertSame(403, $this->FindStatus('forgotten'));
        $this->assertSame(403, $this->FindStatus('protected'));
        $this->assertSame(1, (int) $this->FindValue("SELECT COUNT(*) FROM core_audit_logs WHERE outcome = 'denied'"));

        service('moduleRegistry')->Enable('sample');
        $userId = $this->SignIn('sample.record.view');
        $this->resetServices();
        service('requestContext')->SetUser($userId, 'Sample User');
        $this->withRoutes($routes);
        $this->assertSame(200, $this->FindStatus('protected'));
    }

    /**
     * To check that a disabled module adds no routes
     */
    public function testOnlyEnabledModulesAddRoutes(): void
    {
        $routes = service('routes', false);
        service('moduleRegistry')->RegisterRoutes($routes);
        $this->assertArrayNotHasKey('sample', $routes->getRoutes('GET', false));

        service('moduleRegistry')->Enable('sample');
        service('moduleRegistry')->RegisterRoutes($routes);
        $this->assertArrayHasKey('sample', $routes->getRoutes('GET', false));
    }

    /**
     * To check the rights of the restricted application account
     */
    public function testTheApplicationAccountCannotChangeTheAuditLogOrTables(): void
    {
        (new ScriptRunner($this->connection, WRITEPATH . 'logs/sql'))->Run(ROOTPATH . 'core/Database/Scripts/setup_2_application_rights.sql');
        $this->connection->query('SET LOCAL ROLE nox_core_app');
        service('audit')->Record('system', 'test.write');

        // To try each forbidden statement and return to a working transaction
        foreach (
            [
                "UPDATE core_audit_logs SET action = 'changed'",
                'DELETE FROM core_audit_logs',
                'TRUNCATE core_audit_logs',
                'DELETE FROM core_migrations',
                'DROP TABLE core_settings',
                'CREATE TABLE extra (id INTEGER)',
            ] as $statement
        ) {
            $this->connection->simpleQuery('SAVEPOINT before_statement');

            // To expect a refusal
            try
            {
                $this->connection->simpleQuery($statement);
                $this->fail("Allowed: {$statement}");
            }
            catch (DatabaseException $exception)
            {
                $this->assertMatchesRegularExpression('/permission denied|must be owner/', $exception->getMessage());
            }

            $this->connection->simpleQuery('ROLLBACK TO SAVEPOINT before_statement');
        }
    }
}
