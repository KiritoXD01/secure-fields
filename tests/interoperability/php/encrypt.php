<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/packages/php/vendor/autoload.php';

use SecureFields\Encryptor;
use SecureFields\Key\PublicKey;

if ($argc !== 6) {
    fwrite(STDERR, "usage: encrypt.php <key-id> <public-key-b64> <field> <purpose> <value>\n");
    exit(1);
}

$publicKey = PublicKey::fromBase64($argv[1], $argv[2]);
echo (new Encryptor())->encrypt($argv[5], $argv[3], $argv[4], $publicKey);
