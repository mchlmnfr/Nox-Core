<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Tests the rules that need no database.
 */

namespace Nox\Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use InvalidArgumentException;
use Nox\Core\Foundation\Logging\ReferenceFileHandler;
use Nox\Core\Foundation\Modules\ModuleRegistry;
use Nox\Core\Foundation\Security\SecretBox;
use Nox\Core\Foundation\Settings\SettingDefinition;
use Nox\Core\Modules\SystemParameters\Manifest;
use Nox\Core\Shared\Audit\AuditService;
use Nox\Core\Shared\RequestContext;
use Nox\Tests\_support\SampleManifest;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class FoundationTest extends CIUnitTestCase
{
    /**
     * To create an audit service without using its connection
     */
    private function CreateAudit(): AuditService
    {
        return new AuditService(db_connect('tests'), new RequestContext(null, true));
    }

    /**
     * To check that a secret can be stored and read back
     */
    public function testSecretsAreEncryptedAndTiedToTheKey(): void
    {
        $path = sys_get_temp_dir() . '/nox-' . bin2hex(random_bytes(6)) . '.key';
        SecretBox::CreateKeyFile($path);
        $_ENV['nox.secretKeyFile'] = $path;
        $stored                    = SecretBox::Conceal('example secret');

        $this->assertStringStartsWith(SecretBox::PREFIX, $stored);
        $this->assertStringNotContainsString('example', $stored);
        $this->assertSame('example secret', SecretBox::Reveal($stored));

        // To check that an existing key is never replaced
        try
        {
            SecretBox::CreateKeyFile($path);
            $this->fail('The key was replaced.');
        }
        catch (RuntimeException)
        {
            $this->assertSame('example secret', SecretBox::Reveal($stored));
        }

        file_put_contents($path, base64_encode(random_bytes(32)));
        $this->expectException(RuntimeException::class);

        // To remove the key even though the next call fails
        try
        {
            SecretBox::Reveal($stored);
        }
        finally
        {
            unlink($path);
            unset($_ENV['nox.secretKeyFile']);
        }
    }

    /**
     * To check that sensitive fields never reach the audit log
     */
    public function testAuditMasksSensitiveFieldsAtAnyDepth(): void
    {
        $masked = $this->CreateAudit()->MaskSecrets([
            'name'     => 'A',
            'Password' => 'x',
            'nested'   => ['reset_token' => 'x', 'city' => 'B'],
            'apiKey'   => ['x'],
        ]);

        $this->assertSame([
            'name'     => 'A',
            'Password' => AuditService::MASK,
            'nested'   => ['reset_token' => AuditService::MASK, 'city' => 'B'],
            'apiKey'   => AuditService::MASK,
        ], $masked);
    }

    /**
     * To list manifests that break a rule
     *
     * @return array<string, array{list<SampleManifest>}>
     */
    public static function ListInvalidManifests(): array
    {
        return [
            'upper-case key'           => [[new SampleManifest('Sample')]],
            'key used twice'           => [[new SampleManifest(), new SampleManifest()]],
            'permission of a neighbor' => [[new SampleManifest('sample', [], 'system.record.view')]],
            'permission without parts' => [[new SampleManifest('sample', [], 'sample.view')]],
        ];
    }

    /**
     * To check that invalid manifests are refused
     *
     * @param list<SampleManifest> $manifests
     */
    #[DataProvider('ListInvalidManifests')]
    public function testInvalidManifestsAreRefused(array $manifests): void
    {
        $this->expectException(InvalidArgumentException::class);
        new ModuleRegistry(db_connect('tests'), $this->CreateAudit(), $manifests);
    }

    /**
     * To check that security settings cannot go below their minimum
     */
    public function testSecurityMinimumsHold(): void
    {
        // To find the password length among the core settings
        foreach ((new Manifest())->GetSettings() as $definition)
        {
            // To test only that setting
            if ($definition->code === 'password_min_length')
            {
                $this->assertNotNull($definition->FindProblem(8));
                $this->assertNotNull($definition->FindProblem('12'));
                $this->assertNull($definition->FindProblem(14));
            }
        }

        $this->expectException(InvalidArgumentException::class);
        new SettingDefinition('x', 'X', 'integer', 1, 'a.b.c', 5);
    }

    /**
     * To check that the reference on an error page can be found in the log
     */
    public function testLogLinesCarryTheReference(): void
    {
        $folder  = sys_get_temp_dir() . '/nox-' . bin2hex(random_bytes(6)) . '/';
        $handler = new ReferenceFileHandler(['handles' => ['error'], 'path' => $folder, 'fileExtension' => 'log']);
        mkdir($folder);
        $handler->handle('error', 'Example');
        $path = (string) current((array) glob($folder . '*'));
        $text = (string) file_get_contents($path);
        unlink($path);
        rmdir($folder);

        $this->assertStringContainsString('[' . service('requestContext')->GetRequestId() . '] Example', $text);
    }

    /**
     * To check the format of request identifiers
     */
    public function testRequestIdentifiersAreRandomVersion4(): void
    {
        $first = (new RequestContext(null, false))->GetRequestId();

        $this->assertMatchesRegularExpression('/\A[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/', $first);
        $this->assertNotSame($first, (new RequestContext(null, false))->GetRequestId());
    }
}
