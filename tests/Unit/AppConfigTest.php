<?php

namespace BookManager\Tests\Unit;

use BookManager\Config\AppConfig;
use PHPUnit\Framework\TestCase;

final class AppConfigTest extends TestCase
{
    private string $localConfigPath;
    private bool $createdLocalConfig = false;

    protected function setUp(): void
    {
        $this->localConfigPath = dirname(__DIR__, 2) . '/config/config.local.php';
        if (is_file($this->localConfigPath)) {
            self::markTestSkipped('Remove the local config temporarily to run isolated config tests.');
        }

        foreach (['HOST', 'NAME', 'USER', 'PASSWORD', 'CHARSET'] as $name) {
            putenv('BOOKMANAGER_DB_' . $name);
        }
    }

    protected function tearDown(): void
    {
        if ($this->createdLocalConfig && is_file($this->localConfigPath)) {
            unlink($this->localConfigPath);
        }

        foreach (['HOST', 'NAME', 'USER', 'PASSWORD', 'CHARSET'] as $name) {
            putenv('BOOKMANAGER_DB_' . $name);
        }
    }

    public function testRequiresDatabaseSettings(): void
    {
        self::assertTrue(
            class_exists(AppConfig::class),
            'AppConfig must exist before testing missing database settings.'
        );

        $this->expectException(\RuntimeException::class);
        AppConfig::fromEnvironment();
    }

    public function testEnvironmentSettingsOverrideLocalConfiguration(): void
    {
        self::assertTrue(
            class_exists(AppConfig::class),
            'AppConfig must exist before testing database settings.'
        );

        if (!is_dir(dirname($this->localConfigPath))) {
            mkdir(dirname($this->localConfigPath), 0777, true);
        }
        file_put_contents($this->localConfigPath, <<<'PHP'
<?php
return [
    'host' => 'local-host',
    'database' => 'local-database',
    'username' => 'local-user',
    'password' => 'local-password',
    'charset' => 'latin1',
];
PHP
        );
        $this->createdLocalConfig = true;

        putenv('BOOKMANAGER_DB_HOST=environment-host');
        putenv('BOOKMANAGER_DB_PASSWORD=environment-password');

        $config = AppConfig::fromEnvironment();

        self::assertSame('environment-host', $config->host());
        self::assertSame('local-database', $config->database());
        self::assertSame('local-user', $config->username());
        self::assertSame('environment-password', $config->password());
        self::assertSame('latin1', $config->charset());
    }
}
