<?php

declare(strict_types=1);

/**
 * NOX Core
 * Purpose: Proves that each ported framework security fix is active.
 */

namespace Nox\Tests\Security;

use Closure;
use CodeIgniter\Cache\Handlers\FileHandler;
use CodeIgniter\Email\Email;
use CodeIgniter\HTTP\CURLRequest;
use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\Response;
use CodeIgniter\HTTP\SiteURIFactory;
use CodeIgniter\HTTP\URI;
use CodeIgniter\HTTP\UserAgent;
use CodeIgniter\Model;
use CodeIgniter\Superglobals;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Validation\FormatRules;
use CodeIgniter\Validation\StrictRules\FileRules;
use Config\App;
use Config\Cache;
use Throwable;

require_once __DIR__ . '/../_support/UploadFunctions.php';

final class PortedFixTest extends CIUnitTestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    private string $folder;

    /**
     * To create an empty working folder
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'nox-' . bin2hex(random_bytes(6));
        mkdir($this->folder . '/inner', 0700, true);
    }

    /**
     * To remove the working folder and the simulated uploads
     */
    protected function tearDown(): void
    {
        $_FILES = [];
        helper('filesystem');
        delete_files($this->folder, true);
        @rmdir($this->folder);
        parent::tearDown();
    }

    /**
     * To simulate uploads under the field "file"
     *
     * @param array<string, string|null> $files Content by client name. Null means no file was chosen.
     */
    private function Upload(array $files): FileRules
    {
        $_FILES = ['file' => []];

        // To describe each upload as PHP does
        foreach ($files as $name => $content)
        {
            $path = $this->folder . '/' . bin2hex(random_bytes(4));

            // To write only files that were chosen
            if ($content !== null)
            {
                file_put_contents($path, $content);
            }

            $_FILES['file']['name'][]     = $content === null ? '' : $name;
            $_FILES['file']['type'][]     = 'image/png';
            $_FILES['file']['tmp_name'][] = $content === null ? '' : $path;
            $_FILES['file']['error'][]    = $content === null ? UPLOAD_ERR_NO_FILE : UPLOAD_ERR_OK;
            $_FILES['file']['size'][]     = strlen((string) $content);
        }

        return new FileRules($this->CreateRequest(new App()));
    }

    /**
     * To create a request with the given configuration
     */
    private function CreateRequest(App $config): IncomingRequest
    {
        return new IncomingRequest($config, new \CodeIgniter\HTTP\SiteURI($config), null, new UserAgent());
    }

    /**
     * To return the content of a small image
     */
    private function GetImage(): string
    {
        return (string) base64_decode(self::PNG, true);
    }

    /**
     * To call a protected method of the framework
     *
     * @param Closure $call Runs inside the object
     */
    private function CallInside(object $target, Closure $call): mixed
    {
        return Closure::bind($call, $target, $target::class)();
    }

    /**
     * GHSA-2gr4-ppc7-7mhx
     */
    public function testExtInChecksTheClientExtension(): void
    {
        $this->assertTrue($this->Upload(['a.png' => $this->GetImage()])->ext_in(null, 'file,png'));
        $this->assertFalse($this->Upload(['a.php' => $this->GetImage()])->ext_in(null, 'file,png'));
    }

    /**
     * GHSA-7wmf-pw8j-mc78
     */
    public function testForwardedHttpsNeedsATrustedProxy(): void
    {
        $config           = new App();
        $config->proxyIPs = ['10.0.0.1' => 'X-Forwarded-For'];
        $request          = $this->CreateRequest($config);
        $request->setHeader('X-Forwarded-Proto', 'https');

        $request->setGlobal('server', ['REMOTE_ADDR' => '203.0.113.9']);
        $this->assertFalse($request->isSecure());

        $request->setGlobal('server', ['REMOTE_ADDR' => '10.0.0.1']);
        $this->assertTrue($request->isSecure());
    }

    /**
     * GHSA-9j59-qcxw-q7qm
     */
    public function testSanitizeFilenameRemovesBackslashTraversal(): void
    {
        helper('security');
        $this->assertStringNotContainsString('..\\', sanitize_filename('..\\\\..\\\\secret.txt'));
        $this->assertStringNotContainsString('../', sanitize_filename('.\\./secret.txt'));
    }

    /**
     * GHSA-hhmc-q9hp-r662
     */
    public function testMoveStaysInsideTheTargetFolder(): void
    {
        file_put_contents($this->folder . '/source', 'x');
        $file = new UploadedFile($this->folder . '/source', '../escaped.txt', 'text/plain', 1, UPLOAD_ERR_OK);
        $file->move($this->folder . '/inner');

        $this->assertFileDoesNotExist($this->folder . '/escaped.txt');
        $this->assertFileExists($this->folder . '/inner/escaped.txt');
    }

    /**
     * GHSA-mmj4-63m4-r6h5
     */
    public function testImageRulesCheckTheClientExtension(): void
    {
        $this->assertTrue($this->Upload(['a.png' => $this->GetImage()])->is_image(null, 'file'));
        $this->assertFalse($this->Upload(['a.php' => $this->GetImage()])->is_image(null, 'file'));
        $this->assertFalse($this->Upload(['a.php' => $this->GetImage()])->mime_in(null, 'file,image/png'));
    }

    /**
     * GHSA-4hwf-v4mp-hf6c
     */
    public function testUploadRulesRefuseEmbeddedPhpExtensionsAndTrailingDots(): void
    {
        $this->assertFalse($this->Upload(['a.php.png' => $this->GetImage()])->is_image(null, 'file'));
        $this->assertFalse($this->Upload(['a.phtml.png' => $this->GetImage()])->ext_in(null, 'file,png'));
        $this->assertFalse($this->Upload(['a.png.' => $this->GetImage()])->mime_in(null, 'file,image/png'));
    }

    /**
     * GHSA-cwxp-v62r-xwx2
     */
    public function testAnEmptyEntryDoesNotSkipTheOtherFiles(): void
    {
        $this->assertFalse($this->Upload(['none' => null, 'a.txt' => 'plain text'])->is_image(null, 'file'));
        $this->assertFalse($this->Upload(['none' => null, 'a.txt' => str_repeat('x', 4096)])->max_size(null, 'file,1'));
    }

    /**
     * GHSA-9g9v-xgwj-697h
     */
    public function testCredentialsAreForgottenAfterAFailedRequest(): void
    {
        $config = new App();
        $client = new CURLRequest($config, new URI(), new Response($config), []);

        // To make a request that cannot connect
        try
        {
            $client->request('GET', 'http://127.0.0.1:1/', ['auth' => ['user', 'secret'], 'timeout' => 1]);
            $this->fail('The request should not connect.');
        }
        catch (Throwable $exception)
        {
            $this->assertStringContainsString('7', $exception->getMessage());
        }

        $this->assertStringNotContainsString('secret', (string) json_encode($this->CallInside($client, fn () => $this->config)));
    }

    /**
     * GHSA-9hf2-g3w9-pfmp
     */
    public function testCachePatternStaysInsideTheCacheFolder(): void
    {
        file_put_contents($this->folder . '/outside', 'keep');
        file_put_contents($this->folder . '/inner/entry', 'delete');
        $config                    = new Cache();
        $config->file['storePath'] = $this->folder . '/inner';
        $cache                     = new FileHandler($config);

        $this->assertSame(0, $cache->deleteMatching('../out*'));
        $this->assertFileExists($this->folder . '/outside');
        $this->assertSame(1, $cache->deleteMatching('ent*'));
    }

    /**
     * GHSA-jv74-fx4h-m63x
     */
    public function testReplaceKeepsOnlyAllowedFields(): void
    {
        $model = new class (db_connect('tests')) extends Model
        {
            protected $table         = 'example';
            protected $allowedFields = ['name'];
            public array $stored     = [];

            /**
             * To keep the row instead of saving it
             */
            protected function doReplace(?array $row = null, bool $returnSQL = false)
            {
                $this->stored = (array) $row;

                return true;
            }
        };
        $model->replace(['id' => 1, 'name' => 'a', 'is_admin' => true]);

        $this->assertSame(['id' => 1, 'name' => 'a'], $model->stored);
    }

    /**
     * GHSA-25rf-99hr-7pmr
     */
    public function testNamedPlaceholdersInsideValuesStayText(): void
    {
        $row = db_connect('tests')->query("SELECT ':b:' AS a, :b: AS b", ['b' => "x' OR 1=1"])->getRowArray();

        $this->assertSame(['a' => ':b:', 'b' => "x' OR 1=1"], $row);
    }

    /**
     * GHSA-fwrw-3m6c-cwjh
     */
    public function testPositionalPlaceholdersInsideEscapedStringsStayText(): void
    {
        $row = db_connect('tests')->query("SELECT E'it\\'s ?' AS a, ? AS b", ['x'])->getRowArray();

        $this->assertSame(['a' => "it's ?", 'b' => 'x'], $row);
    }

    /**
     * GHSA-r6ww-xrh2-fhv4
     */
    public function testPathsAreDecodedOnlyOnce(): void
    {
        $server = new Superglobals(['REQUEST_URI' => '/%2561dmin', 'SCRIPT_NAME' => '/index.php'], []);
        $config = new App();
        $uri    = (new SiteURIFactory($config, $server))->createFromGlobals();

        $this->assertSame('%61dmin', rawurldecode($uri->getRoutePath()));
    }

    /**
     * GHSA-q5rv-ww9h-ff7h
     */
    public function testClientAddressComesFromTheTrustedProxy(): void
    {
        $config           = new App();
        $config->proxyIPs = ['10.0.0.1' => 'X-Forwarded-For'];
        $request          = $this->CreateRequest($config);
        $request->setGlobal('server', ['REMOTE_ADDR' => '10.0.0.1']);
        $request->setHeader('X-Forwarded-For', '198.51.100.7, 203.0.113.9');

        $this->assertSame('203.0.113.9', $request->getIPAddress());
    }

    /**
     * GHSA-pvrx-9g2r-72cc
     */
    public function testRecipientsCannotAddSmtpCommands(): void
    {
        $email  = new Email(['protocol' => 'smtp', 'SMTPHost' => '127.0.0.1']);
        $stream = fopen('php://memory', 'w+b');
        $result = $this->CallInside($email, function () use ($stream)
        {
            $this->SMTPConnect = $stream;

            return $this->sendCommand('to', "a@example.com>\r\nDATA");
        });
        rewind($stream);

        $this->assertFalse($result);
        $this->assertSame('', stream_get_contents($stream));
    }

    /**
     * GHSA-9mvf-vfhw-368r
     */
    public function testOversizedAddressesAreRefusedBeforeConversion(): void
    {
        $address = 'a@' . str_repeat('é', 300) . '.example';
        $email   = new Email();
        $after   = $this->CallInside($email, function () use ($address)
        {
            $this->validateEmailForShell($address);

            return $address;
        });

        $this->assertSame($address, $after);
        $this->assertFalse($email->isValidEmail($address));
        $this->assertFalse((new FormatRules())->valid_email($address));
    }

    /**
     * GHSA-c588-m3r4-fr4j
     */
    public function testWildcardRulesCoverKeysThatContainDots(): void
    {
        $validation = service('validation', null, false);
        $validation->setRules(['items.*.id' => 'required|integer']);
        $isValid = $validation->run(['items' => ['1' => ['id' => 5], 'a.b' => ['id' => 'not a number']]]);

        $this->assertFalse($isValid);
        $this->assertStringNotContainsString('not a number', (string) json_encode($validation->getValidated()));
    }

    /**
     * GHSA-xvgh-pg9q-6xg7
     */
    public function testLongNumbersDoNotExhaustTheMatcher(): void
    {
        $input = str_repeat('1', 100_000) . 'x';
        $rules = new FormatRules();
        $start = hrtime(true);

        $this->assertFalse($rules->numeric($input));
        $this->assertFalse($rules->decimal($input));
        // The unpatched pattern needs time that grows with the square of the length
        $this->assertLessThan(100, (hrtime(true) - $start) / 1e6);
    }
}
