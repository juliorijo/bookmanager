<?php

namespace BookManager\Tests\Support;

use PDO;
use PHPUnit\Framework\TestCase;
use RuntimeException;

abstract class MySqlTestCase extends TestCase
{
    protected PDO $pdo;

    protected function setUp(): void
    {
        parent::setUp();

        $dsn = getenv('BOOKMANAGER_TEST_DSN');
        $username = getenv('BOOKMANAGER_TEST_USER');
        $password = getenv('BOOKMANAGER_TEST_PASSWORD');
        if ($dsn === false || $username === false || $password === false) {
            self::markTestSkipped('Set BOOKMANAGER_TEST_DSN/USER/PASSWORD for disposable MySQL integration tests.');
        }

        if (strncmp($dsn, 'mysql:', 6) !== 0
            || preg_match('/(?:^|;)dbname=([^;]+)/i', substr($dsn, 6), $matches) !== 1
            || substr($matches[1], -5) !== '_test'
        ) {
            throw new RuntimeException('Integration tests require a MySQL database whose name ends in _test.');
        }

        $this->pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    }
}
