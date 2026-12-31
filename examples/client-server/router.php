<?php

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';

use SecureFields\Examples\ClientServer\DemoApp;
use SecureFields\Examples\ClientServer\KeyStore;
use SecureFields\Examples\ClientServer\StaticFiles;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($path) || $path === '') {
    $path = '/';
}

$publicFile = __DIR__ . '/public' . $path;
if ($path !== '/' && is_file($publicFile)) {
    return false;
}

if ($path === '/') {
    return false;
}

$static = new StaticFiles(
    dirname(__DIR__, 2) . '/packages/javascript/dist',
    dirname(__DIR__, 2) . '/packages/javascript/node_modules',
);
$staticResult = $static->serve($path);
if ($staticResult !== null) {
    http_response_code($staticResult->status);
    foreach ($staticResult->headers as $name => $value) {
        header($name . ': ' . $value);
    }
    echo $staticResult->body;

    return true;
}

$store = new KeyStore(__DIR__ . '/private');
try {
    $app = new DemoApp($store->load());
} catch (Throwable) {
    http_response_code(503);
    header('Content-Type: text/plain; charset=utf-8');
    echo "Demo key file is missing. Run examples/client-server/bin/generate-keys.php\n";

    return true;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$body = file_get_contents('php://input');
if ($body === false) {
    $body = '';
}

$result = $app->handle($method, $path, $contentType, $body);
http_response_code($result->status);
foreach ($result->headers as $name => $value) {
    header($name . ': ' . $value);
}
echo $result->body;

return true;
