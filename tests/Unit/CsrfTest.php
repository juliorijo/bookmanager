<?php

namespace BookManager\Tests\Unit;

use BookManager\Security\Csrf;
use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
        }
    }

    public function testTokenMustMatchTheCurrentSession(): void
    {
        self::assertTrue(class_exists(Csrf::class), 'Csrf must exist before token validation is tested.');

        $token = Csrf::token();

        self::assertNotSame('', $token);
        self::assertTrue(Csrf::verify($token));
        self::assertFalse(Csrf::verify($token . 'tampered'));
        self::assertFalse(Csrf::verify(null));
    }
}
