<?php

namespace BookManager\Tests\Integration;

use BookManager\Controller\AuthController;
use BookManager\Repository\AdminRepository;
use BookManager\Security\Auth;
use BookManager\Security\Csrf;
use BookManager\Tests\Support\MySqlTestCase;

final class AdminSetupTest extends MySqlTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $_SESSION = [];
        $this->importSchema();
    }

    protected function tearDown(): void
    {
        if (isset($this->pdo)) {
            foreach (['titulos', 'tiendas', 'publicadores', 'bookmanager_admins'] as $table) {
                $this->pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
            }
        }

        parent::tearDown();
    }

    public function testFirstAdminSetupWorksOnceAndStoresOnlyAPasswordHash(): void
    {
        self::assertTrue(class_exists(AdminRepository::class), 'AdminRepository must exist before setup is tested.');
        self::assertTrue(class_exists(AuthController::class), 'AuthController must exist before setup is tested.');

        $admins = new AdminRepository($this->pdo);
        $auth = new Auth($admins);
        $setupSecret = 'test-only-bookmanager-setup-secret-32chars';
        $controller = new AuthController($admins, $auth, $setupSecret);
        $input = [
            'setup_token' => $setupSecret,
            'admin_id' => 'first-admin',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ];

        self::assertFalse($controller->setup('GET', $input, Csrf::token())['success']);
        self::assertSame(0, $admins->count());

        $first = $controller->setup('POST', $input, Csrf::token());

        self::assertTrue($first['success']);
        self::assertSame(1, $admins->count());
        $hash = $admins->passwordHashFor('first-admin');
        self::assertNotSame('correct-horse-battery', $hash);
        self::assertTrue(password_verify('correct-horse-battery', $hash));

        $input['admin_id'] = 'second-admin';
        $input['password'] = 'another-valid-password';
        $input['password_confirmation'] = 'another-valid-password';
        $second = $controller->setup('POST', $input, Csrf::token());

        self::assertFalse($second['success']);
        self::assertSame(1, $admins->count());
    }

    public function testInvalidCsrfAndCompetingFirstAdminInsertCannotCreateAccounts(): void
    {
        self::assertTrue(class_exists(AdminRepository::class), 'AdminRepository must exist before setup is tested.');
        self::assertTrue(class_exists(AuthController::class), 'AuthController must exist before setup is tested.');

        $admins = new AdminRepository($this->pdo);
        $setupSecret = 'test-only-bookmanager-setup-secret-32chars';
        $controller = new AuthController($admins, new Auth($admins), $setupSecret);
        $input = [
            'setup_token' => $setupSecret,
            'admin_id' => 'first-admin',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ];

        self::assertFalse($controller->setup('POST', $input, 'invalid-token')['success']);
        self::assertSame(0, $admins->count());

        self::assertTrue($admins->createFirst('first-admin', password_hash('one-password', PASSWORD_DEFAULT)));
        self::assertFalse($admins->createFirst('second-admin', password_hash('another-password', PASSWORD_DEFAULT)));
        self::assertSame(1, $admins->count());
    }

    public function testWrongSetupSecretCannotCreateFirstAdmin(): void
    {
        self::assertTrue(class_exists(AdminRepository::class), 'AdminRepository must exist before setup is tested.');
        self::assertTrue(class_exists(AuthController::class), 'AuthController must exist before setup is tested.');

        $admins = new AdminRepository($this->pdo);
        $controller = new AuthController(
            $admins,
            new Auth($admins),
            'test-only-bookmanager-setup-secret-32chars'
        );
        $result = $controller->setup('POST', [
            'setup_token' => 'incorrect-setup-secret',
            'admin_id' => 'attacker',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ], Csrf::token());

        self::assertFalse($result['success']);
        self::assertSame(0, $admins->count());
    }

    public function testLoginAndLogoutRequirePostAndValidCsrfTokens(): void
    {
        $admins = new AdminRepository($this->pdo);
        $password = 'correct-horse-battery';
        self::assertTrue($admins->createFirst('first-admin', password_hash($password, PASSWORD_DEFAULT)));
        $auth = new Auth($admins);
        $controller = new AuthController($admins, $auth);

        $loginInput = ['admin_id' => 'first-admin', 'password' => $password];
        self::assertFalse($controller->login('GET', $loginInput, Csrf::token())['success']);
        self::assertFalse($controller->login('POST', $loginInput, 'invalid-token')['success']);
        self::assertFalse($auth->check());
        self::assertTrue($controller->login('POST', $loginInput, Csrf::token())['success']);
        self::assertTrue($auth->check());

        self::assertFalse($controller->logout('GET', Csrf::token())['success']);
        self::assertFalse($controller->logout('POST', 'invalid-token')['success']);
        self::assertTrue($auth->check());
        self::assertTrue($controller->logout('POST', Csrf::token())['success']);
        self::assertFalse($auth->check());
    }

    public function testSetupIsUnavailableWithoutALongConfiguredSecret(): void
    {
        $admins = new AdminRepository($this->pdo);
        foreach ([null, 'too-short'] as $setupSecret) {
            $controller = new AuthController($admins, new Auth($admins), $setupSecret);
            $result = $controller->setup('POST', [
                'setup_token' => 'test-only-bookmanager-setup-secret-32chars',
                'admin_id' => 'first-admin',
                'password' => 'correct-horse-battery',
                'password_confirmation' => 'correct-horse-battery',
            ], Csrf::token());

            self::assertFalse($result['success']);
        }
        self::assertSame(0, $admins->count());
    }

    private function importSchema(): void
    {
        $sql = file_get_contents(dirname(__DIR__, 2) . '/database/import.sql');
        self::assertNotFalse($sql);

        $statement = $this->pdo->query($sql);
        self::assertInstanceOf(\PDOStatement::class, $statement);
        while ($statement->nextRowset()) {
        }
        $statement->closeCursor();
    }
}
