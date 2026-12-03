<?php

namespace BookManager\Tests\Unit;

use BookManager\Repository\AdminAccountStore;
use BookManager\Security\Auth;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class AuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
    }

    public function testBootstrapStartsSessionWithHttpOnlyAndSameSiteCookieSettings(): void
    {
        self::assertSame(PHP_SESSION_ACTIVE, session_status());

        $cookie = session_get_cookie_params();
        self::assertTrue($cookie['httponly']);
        self::assertSame('Lax', $cookie['samesite']);
    }

    public function testUnauthenticatedSessionIsRejected(): void
    {
        self::assertTrue(class_exists(Auth::class), 'Auth must exist before session authorization is tested.');
        $auth = new Auth($this->repositoryWithHash(null));

        self::assertFalse($auth->check());
        $this->expectException(RuntimeException::class);
        $auth->requireAdmin();
    }

    public function testSuccessfulLoginRegeneratesSessionIdentifier(): void
    {
        self::assertTrue(class_exists(Auth::class), 'Auth must exist before login is tested.');
        $auth = new Auth($this->repositoryWithHash(password_hash('correct-password', PASSWORD_DEFAULT)));
        $oldSessionId = session_id();

        self::assertTrue($auth->login('first-admin', 'correct-password'));
        self::assertNotSame($oldSessionId, session_id());
        self::assertTrue($auth->check());
        self::assertSame('first-admin', $_SESSION['admin_id']);
    }

    public function testFailedLoginDoesNotAuthenticate(): void
    {
        self::assertTrue(class_exists(Auth::class), 'Auth must exist before login is tested.');
        $auth = new Auth($this->repositoryWithHash(password_hash('correct-password', PASSWORD_DEFAULT)));

        self::assertFalse($auth->login('first-admin', 'wrong-password'));
        self::assertFalse($auth->check());
    }

    public function testLogoutClearsAuthenticatedSession(): void
    {
        self::assertTrue(class_exists(Auth::class), 'Auth must exist before logout is tested.');
        $auth = new Auth($this->repositoryWithHash(null));
        $_SESSION['admin_id'] = 'first-admin';

        $auth->logout();

        self::assertFalse($auth->check());
        self::assertArrayNotHasKey('admin_id', $_SESSION);
    }

    private function repositoryWithHash(?string $hash): AdminAccountStore
    {
        $repository = $this->createMock(AdminAccountStore::class);
        $repository->method('passwordHashFor')->willReturn($hash);

        return $repository;
    }
}
