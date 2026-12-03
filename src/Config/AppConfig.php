<?php

namespace BookManager\Config;

use RuntimeException;

final class AppConfig
{
    private function __construct(
        private readonly string $host,
        private readonly string $database,
        private readonly string $username,
        private readonly string $password,
        private readonly string $charset
    ) {
    }

    public static function fromEnvironment(): self
    {
        $localConfigPath = dirname(__DIR__, 2) . '/config/config.local.php';
        $localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
        if (!is_array($localConfig)) {
            throw new RuntimeException('Local configuration must return an array.');
        }

        $values = [];
        foreach ([
            'host' => ['BOOKMANAGER_DB_HOST', null],
            'database' => ['BOOKMANAGER_DB_NAME', null],
            'username' => ['BOOKMANAGER_DB_USER', null],
            'password' => ['BOOKMANAGER_DB_PASSWORD', null],
            'charset' => ['BOOKMANAGER_DB_CHARSET', 'utf8mb4'],
        ] as $key => [$environmentName, $default]) {
            $environmentValue = getenv($environmentName);
            $value = $environmentValue !== false && $environmentValue !== ''
                ? $environmentValue
                : ($localConfig[$key] ?? $default);

            if (!is_string($value) || $value === '') {
                if ($key === 'password') {
                    throw new RuntimeException('Database password is required.');
                }

                if ($value === null || $value === '') {
                    throw new RuntimeException('Database ' . $key . ' is required.');
                }

                throw new RuntimeException('Database ' . $key . ' must be a string.');
            }

            $values[$key] = $value;
        }

        return new self(
            $values['host'],
            $values['database'],
            $values['username'],
            $values['password'],
            $values['charset']
        );
    }

    public function host(): string
    {
        return $this->host;
    }

    public function database(): string
    {
        return $this->database;
    }

    public function username(): string
    {
        return $this->username;
    }

    public function password(): string
    {
        return $this->password;
    }

    public function charset(): string
    {
        return $this->charset;
    }
}
