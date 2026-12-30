<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/packages/php/vendor/autoload.php';

use SecureFields\Decryptor;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Key\KeyPair;
use SecureFields\Key\KeyRing;

if ($argc !== 5) {
    fwrite(STDERR, "usage: decrypt.php <key-id> <keypair-b64> <field> <purpose>\n");
    exit(1);
}

$payload = stream_get_contents(STDIN);
if ($payload === false) {
    fwrite(STDERR, "invalid_payload\n");
    exit(1);
}

$ring = new KeyRing();
$ring->add(KeyPair::fromBase64Keypair($argv[1], $argv[2]));

try {
    $decrypted = (new Decryptor($ring))->decrypt($payload, $argv[3], $argv[4]);
} catch (InvalidPayloadException) {
    fwrite(STDERR, "invalid_payload\n");
    exit(2);
}

echo $decrypted->value;
