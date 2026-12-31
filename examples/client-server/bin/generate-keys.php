<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use SecureFields\Examples\ClientServer\KeyStore;

$overwrite = in_array('--force', $argv, true);
$store = new KeyStore(dirname(__DIR__) . '/private');

try {
    $keyPair = $store->generate($overwrite);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}

fwrite(STDOUT, "Wrote demo key file to examples/client-server/private/keypair.json\n");
fwrite(STDOUT, "Public key id: " . $keyPair->keyId . "\n");
fwrite(STDOUT, "Keep the private key file out of Git, logs, and the browser.\n");
$keyPair->wipe();
