<?php

declare(strict_types=1);

$autoload = dirname(__DIR__, 3) . '/packages/php/vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, "Install PHP dependencies first: composer install --working-dir=packages/php\n");
    exit(1);
}

require $autoload;

spl_autoload_register(static function (string $class): void {
    $prefix = 'SecureFields\\Examples\\ClientServer\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $path = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($path)) {
        require $path;
    }
});
