<?php

namespace BookManager\Tests\Integration;

use BookManager\Repository\AdminRepository;
use BookManager\Tests\Support\MySqlTestCase;
use PDOStatement;
use RuntimeException;

final class RequestFlowTest extends MySqlTestCase
{
    private $serverProcess;
    private int $serverPort;
    private ?string $sessionCookie = null;
    private ?string $secondarySessionCookie = null;
    private array $originalEnvironment = [];
    private ?string $serverLogPath = null;

    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->importSchema();
        $this->configureApplicationEnvironment();
        $this->startWebServer();
    }

    protected function tearDown(): void
    {
        if (is_resource($this->serverProcess)) {
            proc_terminate($this->serverProcess);
            proc_close($this->serverProcess);
        }
        if ($this->serverLogPath !== null && is_file($this->serverLogPath)) {
            unlink($this->serverLogPath);
        }

        foreach ($this->originalEnvironment as $name => $value) {
            if ($value === false) {
                putenv($name);
            } else {
                putenv($name . '=' . $value);
            }
        }

        if (isset($this->pdo)) {
            foreach (['titulos', 'tiendas', 'publicadores', 'bookmanager_admins'] as $table) {
                $this->pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
            }
        }

        parent::tearDown();
    }

    public function testUnauthenticatedRedirectAndOneTimeSetup(): void
    {
        $response = $this->request('GET', '?page=home');
        self::assertSame(303, $response['status']);
        self::assertStringContainsString('page=login', $response['location']);
        self::assertStringContainsString(
            'Crear el primer administrador',
            $this->request('GET', '?page=login')['body']
        );
        self::assertSame(
            303,
            $this->request('POST', '?action=store-save', ['id_tienda' => '9998'])['status']
        );
        self::assertFalse($this->pdo->query("SELECT id_tienda FROM tiendas WHERE id_tienda = '9998'")->fetchColumn());

        $setupPage = $this->request('GET', '?page=setup');
        self::assertSame(200, $setupPage['status']);
        self::assertStringContainsString('Crear el primer administrador', $setupPage['body']);
        self::assertStringContainsString('name="setup_token"', $setupPage['body']);
        $token = $this->csrfToken($setupPage['body']);

        $wrongSecret = $this->request('POST', '?action=setup', [
            'setup_token' => 'incorrect-setup-secret',
            'admin_id' => 'attacker',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ], $token);
        self::assertSame(403, $wrongSecret['status']);
        self::assertSame(0, (new AdminRepository($this->pdo))->count());

        $setupResult = $this->request('POST', '?action=setup', [
            'setup_token' => 'test-only-bookmanager-setup-secret-32chars',
            'admin_id' => 'bookmanager-admin',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
            'csrf_token' => $token,
        ]);
        self::assertSame(303, $setupResult['status']);
        self::assertSame(1, (new AdminRepository($this->pdo))->count());

        $closedSetup = $this->request('GET', '?page=setup');
        self::assertSame(404, $closedSetup['status']);
        self::assertStringNotContainsString('Crear el primer administrador', $closedSetup['body']);
        $closedSetupPost = $this->request('POST', '?action=setup', [
            'admin_id' => 'second-admin',
            'password' => 'another-correct-password',
            'password_confirmation' => 'another-correct-password',
        ], 'invalid-token');
        self::assertSame(404, $closedSetupPost['status']);
        self::assertStringNotContainsString('Crear el primer administrador', $closedSetupPost['body']);
    }

    public function testStoreCrudRequiresAuthenticationCsrfAndPost(): void
    {
        $this->createAdminAndLogin();
        self::assertStringContainsString('<h1>Inicio</h1>', $this->request('GET', '?page=home')['body']);

        $storePage = $this->request('GET', '?page=stores');
        self::assertSame(200, $storePage['status']);
        self::assertStringContainsString('Tiendas', $storePage['body']);
        self::assertStringContainsString('confirm(', $storePage['body']);
        self::assertSame(200, $this->request('GET', '?page=store-create')['status']);
        $token = $this->csrfToken($storePage['body']);

        $store = [
            'id_tienda' => '9998',
            'nombre_tienda' => 'Request Test Store',
            'direcc_tienda' => '100 Test Street',
            'ciudad' => 'Springfield',
            'estado' => 'CA',
            'pais' => 'USA',
            'cod_postal' => '90210',
            'terminos' => 'Net 30',
        ];
        $secondaryLogin = $this->request('GET', '?page=login', [], null, true);
        $secondaryLoginResult = $this->request('POST', '?action=login', [
            'admin_id' => 'bookmanager-admin',
            'password' => 'correct-horse-battery',
        ], $this->csrfToken($secondaryLogin['body']), true);
        self::assertSame(303, $secondaryLoginResult['status']);
        self::assertSame(
            403,
            $this->request('POST', '?action=store-save', $store, $token, true)['status']
        );
        self::assertFalse($this->pdo->query("SELECT id_tienda FROM tiendas WHERE id_tienda = '9998'")->fetchColumn());

        $invalidStoreRequest = $this->request('POST', '?action=store-save', $store, 'invalid-token');
        self::assertSame(403, $invalidStoreRequest['status'], $invalidStoreRequest['body']);
        self::assertFalse($this->pdo->query("SELECT id_tienda FROM tiendas WHERE id_tienda = '9998'")->fetchColumn());

        self::assertSame(405, $this->request('GET', '?action=store-delete&id=9998')['status']);
        self::assertSame(303, $this->request('POST', '?action=store-save', $store, $token)['status']);
        self::assertSame(
            'Request Test Store',
            $this->pdo->query("SELECT nombre_tienda FROM tiendas WHERE id_tienda = '9998'")->fetchColumn()
        );

        $editPage = $this->request('GET', '?page=store-edit&id=9998');
        self::assertSame(200, $editPage['status']);
        self::assertStringContainsString('Request Test Store', $editPage['body']);
        $store['nombre_tienda'] = 'Updated Request Store';
        self::assertSame(
            303,
            $this->request('POST', '?action=store-save&id=9998', $store, $this->csrfToken($editPage['body']))['status']
        );
        self::assertSame(
            'Updated Request Store',
            $this->pdo->query("SELECT nombre_tienda FROM tiendas WHERE id_tienda = '9998'")->fetchColumn()
        );

        $storeList = $this->request('GET', '?page=stores');
        self::assertSame(
            303,
            $this->request('POST', '?action=store-delete&id=9998', [], $this->csrfToken($storeList['body']))['status']
        );
        self::assertFalse($this->pdo->query("SELECT id_tienda FROM tiendas WHERE id_tienda = '9998'")->fetchColumn());
        self::assertSame(405, $this->request('GET', '?action=logout')['status']);
        self::assertSame(403, $this->request('POST', '?action=logout', [], 'invalid-token')['status']);
        self::assertSame(
            303,
            $this->request('POST', '?action=logout', [], $this->csrfToken($storeList['body']))['status']
        );
        self::assertSame(303, $this->request('GET', '?page=home')['status']);
    }

    public function testTitleCrudRendersEscapedValuesAndExistingPublishers(): void
    {
        $this->createAdminAndLogin();
        $form = $this->request('GET', '?page=title-create');
        self::assertSame(200, $form['status']);
        self::assertStringContainsString('value="0736"', $form['body']);
        self::assertStringContainsString('value="0877"', $form['body']);

        $title = [
            'id_titulo' => 'ZZ9999',
            'titulo' => 'Request Test Title',
            'tipo' => 'business',
            'id_pub' => '0736',
            'precio' => '0',
            'avance' => '',
            'total_ventas' => '',
            'notas' => '<script>alert(1)</script>',
            'fecha_pub' => '2020-01-02T03:04',
            'contrato' => '1',
        ];
        $token = $this->csrfToken($form['body']);
        $invalidTitle = $title;
        $invalidTitle['precio'] = '-1';
        $invalidResponse = $this->request('POST', '?action=title-save', $invalidTitle, $token);
        self::assertSame(422, $invalidResponse['status'], $invalidResponse['body']);
        self::assertStringContainsString('Price must be zero or greater.', $invalidResponse['body']);
        self::assertFalse($this->pdo->query("SELECT id_titulo FROM titulos WHERE id_titulo = 'ZZ9999'")->fetchColumn());

        self::assertSame(303, $this->request('POST', '?action=title-save', $title, $token)['status']);
        self::assertSame(
            '0736',
            $this->pdo->query("SELECT id_pub FROM titulos WHERE id_titulo = 'ZZ9999'")->fetchColumn()
        );
        self::assertSame(
            0.0,
            (float) $this->pdo->query("SELECT precio FROM titulos WHERE id_titulo = 'ZZ9999'")->fetchColumn()
        );

        $editForm = $this->request('GET', '?page=title-edit&id=ZZ9999');
        self::assertSame(200, $editForm['status']);
        $title['titulo'] = 'Updated Request Title';
        self::assertSame(
            303,
            $this->request('POST', '?action=title-save&id=ZZ9999', $title, $this->csrfToken($editForm['body']))['status']
        );
        self::assertSame(
            'Updated Request Title',
            $this->pdo->query("SELECT titulo FROM titulos WHERE id_titulo = 'ZZ9999'")->fetchColumn()
        );

        $titleList = $this->request('GET', '?page=titles');
        self::assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $titleList['body']);
        self::assertSame(405, $this->request('GET', '?action=title-delete&id=ZZ9999')['status']);
        self::assertSame(303, $this->request(
            'POST',
            '?action=title-delete&id=ZZ9999',
            [],
            $this->csrfToken($titleList['body'])
        )['status']);
        self::assertFalse($this->pdo->query("SELECT id_titulo FROM titulos WHERE id_titulo = 'ZZ9999'")->fetchColumn());
    }

    private function createAdminAndLogin(): void
    {
        $setup = $this->request('GET', '?page=setup');
        self::assertSame(200, $setup['status']);
        $this->request('POST', '?action=setup', [
            'setup_token' => 'test-only-bookmanager-setup-secret-32chars',
            'admin_id' => 'bookmanager-admin',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
            'csrf_token' => $this->csrfToken($setup['body']),
        ]);

        $login = $this->request('GET', '?page=login');
        self::assertSame(200, $login['status']);
        $response = $this->request('POST', '?action=login', [
            'admin_id' => 'bookmanager-admin',
            'password' => 'correct-horse-battery',
            'csrf_token' => $this->csrfToken($login['body']),
        ]);
        self::assertSame(303, $response['status']);
    }

    private function request(
        string $method,
        string $path,
        array $data = [],
        ?string $csrfToken = null,
        bool $secondarySession = false
    ): array
    {
        if ($csrfToken !== null) {
            $data['csrf_token'] = $csrfToken;
        }

        $headers = ['Content-Type: application/x-www-form-urlencoded'];
        $sessionCookie = $secondarySession ? $this->secondarySessionCookie : $this->sessionCookie;
        if ($sessionCookie !== null) {
            $headers[] = 'Cookie: ' . $sessionCookie;
        }
        $options = [
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => http_build_query($data),
                'ignore_errors' => true,
                'follow_location' => 0,
                'max_redirects' => 0,
                'timeout' => 5,
            ],
        ];
        $body = file_get_contents(
            'http://127.0.0.1:' . $this->serverPort . '/public/index.php' . $path,
            false,
            stream_context_create($options)
        );
        if ($body === false) {
            throw new RuntimeException('Request to the local BookManager server failed.');
        }

        $responseHeaders = $http_response_header ?? [];
        $status = 0;
        $location = '';
        foreach ($responseHeaders as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d+)/', $header, $matches) === 1) {
                $status = (int) $matches[1];
            } elseif (stripos($header, 'Location:') === 0) {
                $location = trim(substr($header, strlen('Location:')));
            } elseif (stripos($header, 'Set-Cookie:') === 0
                && preg_match('/PHPSESSID=([^;]+)/', $header, $matches) === 1
            ) {
                if ($secondarySession) {
                    $this->secondarySessionCookie = 'PHPSESSID=' . $matches[1];
                } else {
                    $this->sessionCookie = 'PHPSESSID=' . $matches[1];
                }
            }
        }

        return ['status' => $status, 'location' => $location, 'body' => $body];
    }

    private function csrfToken(string $html): string
    {
        if (preg_match('/name="csrf_token"\s+value="([^"]+)"/', $html, $matches) !== 1) {
            throw new RuntimeException('The rendered form did not contain a CSRF token.');
        }

        return html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    private function importSchema(): void
    {
        $sql = file_get_contents(dirname(__DIR__, 2) . '/database/import.sql');
        self::assertNotFalse($sql);

        $statement = $this->pdo->query($sql);
        self::assertInstanceOf(PDOStatement::class, $statement);
        while ($statement->nextRowset()) {
        }
        $statement->closeCursor();
    }

    private function configureApplicationEnvironment(): void
    {
        $dsn = getenv('BOOKMANAGER_TEST_DSN');
        if (!is_string($dsn)
            || preg_match('/(?:^|;)host=([^;]+)/i', substr($dsn, 6), $host) !== 1
            || preg_match('/(?:^|;)dbname=([^;]+)/i', substr($dsn, 6), $database) !== 1
        ) {
            throw new RuntimeException('The request-flow test requires a configured MySQL test DSN.');
        }

        $settings = [
            'BOOKMANAGER_DB_HOST' => $host[1],
            'BOOKMANAGER_DB_NAME' => $database[1],
            'BOOKMANAGER_DB_USER' => getenv('BOOKMANAGER_TEST_USER'),
            'BOOKMANAGER_DB_PASSWORD' => getenv('BOOKMANAGER_TEST_PASSWORD'),
            'BOOKMANAGER_DB_CHARSET' => 'utf8mb4',
            'BOOKMANAGER_SETUP_TOKEN' => 'test-only-bookmanager-setup-secret-32chars',
        ];
        foreach ($settings as $name => $value) {
            $this->originalEnvironment[$name] = getenv($name);
            putenv($name . '=' . $value);
        }
    }

    private function startWebServer(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
        if ($socket === false) {
            throw new RuntimeException('Could not reserve a port for the BookManager test server: ' . $errorMessage);
        }
        $address = stream_socket_get_name($socket, false);
        fclose($socket);
        if ($address === false) {
            throw new RuntimeException('Could not determine the BookManager test server port.');
        }
        $this->serverPort = (int) substr($address, strrpos($address, ':') + 1);

        $applicationDirectory = dirname(__DIR__, 2);
        $logPath = tempnam(sys_get_temp_dir(), 'bookmanager-test-server-');
        if ($logPath === false) {
            throw new RuntimeException('Could not create a log file for the BookManager test server.');
        }
        $this->serverLogPath = $logPath;
        $this->serverProcess = proc_open(
            [PHP_BINARY, '-S', '127.0.0.1:' . $this->serverPort, '-t', $applicationDirectory],
            [
                0 => ['pipe', 'r'],
                1 => ['file', $this->serverLogPath, 'a'],
                2 => ['file', $this->serverLogPath, 'a'],
            ],
            $pipes,
            $applicationDirectory
        );
        if (!is_resource($this->serverProcess)) {
            throw new RuntimeException('Could not start the BookManager test server.');
        }
        fclose($pipes[0]);

        $deadline = microtime(true) + 5;
        do {
            $connection = @stream_socket_client('tcp://127.0.0.1:' . $this->serverPort, $errorCode, $errorMessage, 0.1);
            if ($connection !== false) {
                fclose($connection);
                return;
            }
            usleep(50000);
        } while (microtime(true) < $deadline);

        $log = file_get_contents($this->serverLogPath);
        throw new RuntimeException('The BookManager test server did not start listening: ' . $log);
    }
}
