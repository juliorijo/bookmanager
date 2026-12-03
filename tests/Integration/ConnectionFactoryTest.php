<?php

namespace BookManager\Tests\Integration;

use BookManager\Config\AppConfig;
use BookManager\Database\ConnectionFactory;
use BookManager\Tests\Support\MySqlTestCase;
use PDO;

final class ConnectionFactoryTest extends MySqlTestCase
{
    public function testCreatesExceptionModeMysqlConnectionWithNativePrepares(): void
    {
        self::assertTrue(class_exists(ConnectionFactory::class), 'ConnectionFactory must exist before connection is tested.');

        $dsn = substr((string) getenv('BOOKMANAGER_TEST_DSN'), 6);
        self::assertSame(1, preg_match('/(?:^|;)host=([^;]+)/i', $dsn, $host));
        self::assertSame(1, preg_match('/(?:^|;)dbname=([^;]+)/i', $dsn, $database));
        putenv('BOOKMANAGER_DB_HOST=' . $host[1]);
        putenv('BOOKMANAGER_DB_NAME=' . $database[1]);
        putenv('BOOKMANAGER_DB_USER=' . getenv('BOOKMANAGER_TEST_USER'));
        putenv('BOOKMANAGER_DB_PASSWORD=' . getenv('BOOKMANAGER_TEST_PASSWORD'));
        putenv('BOOKMANAGER_DB_CHARSET=utf8mb4');

        $connection = ConnectionFactory::create(AppConfig::fromEnvironment());

        self::assertSame('mysql', $connection->getAttribute(PDO::ATTR_DRIVER_NAME));
        self::assertSame(PDO::ERRMODE_EXCEPTION, $connection->getAttribute(PDO::ATTR_ERRMODE));
        self::assertSame(0, $connection->getAttribute(PDO::ATTR_EMULATE_PREPARES));
    }
}
