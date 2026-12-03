<?php

require dirname(__DIR__) . '/vendor/autoload.php';

$applicationBootstrap = dirname(__DIR__) . '/bootstrap.php';
if (is_file($applicationBootstrap)) {
    require $applicationBootstrap;
}

spl_autoload_register(static function (string $className): void {
    $prefix = 'BookManager\\Tests\\';
    if (strncmp($className, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relativeClass = substr($className, strlen($prefix));
    $testPath = __DIR__ . '/' . str_replace('\\', '/', $relativeClass) . '.php';
    if (is_file($testPath)) {
        require $testPath;
    }
});
