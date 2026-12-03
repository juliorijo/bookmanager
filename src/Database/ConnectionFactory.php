<?php

namespace BookManager\Database;

use BookManager\Config\AppConfig;
use PDO;

final class ConnectionFactory
{
    public static function create(AppConfig $config): PDO
    {
        return new PDO(
            'mysql:host=' . $config->host()
                . ';dbname=' . $config->database()
                . ';charset=' . $config->charset(),
            $config->username(),
            $config->password(),
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }
}
