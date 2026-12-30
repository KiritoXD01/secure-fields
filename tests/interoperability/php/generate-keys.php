<?php

declare(strict_types=1);

require dirname(__DIR__, 3) . '/packages/php/vendor/autoload.php';

use SecureFields\Encoding\Base64;
use SecureFields\Key\KeyPair;

if ($argc !== 2) {
    fwrite(STDERR, "usage: generate-keys.php <output-dir>\n");
    exit(1);
}

$outputDir = $argv[1];
if (!is_dir($outputDir) && !mkdir($outputDir, 0700, true) && !is_dir($outputDir)) {
    fwrite(STDERR, "unable to create output directory\n");
    exit(1);
}

$keyPair = KeyPair::generate('key_01');
file_put_contents($outputDir . '/metadata.json', json_encode($keyPair->publicMetadata(), JSON_THROW_ON_ERROR));
file_put_contents($outputDir . '/public.b64', $keyPair->publicKey()->toBase64());
file_put_contents($outputDir . '/secret.b64', Base64::encode($keyPair->secretKeyBytes()));
file_put_contents($outputDir . '/keypair.b64', $keyPair->exportKeypairBase64());
chmod($outputDir . '/secret.b64', 0600);
chmod($outputDir . '/keypair.b64', 0600);
$keyPair->wipe();
