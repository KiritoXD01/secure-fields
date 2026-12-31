<?php

declare(strict_types=1);

namespace SecureFields\Examples\ClientServer;

use RuntimeException;
use SecureFields\Key\KeyPair;

/**
 * Local demo key file. Keep this path outside the web root and out of Git.
 */
final class KeyStore
{
    public const KEY_ID = 'key_01';

    public const FILE_NAME = 'keypair.json';

    public function __construct(
        private readonly string $directory,
    ) {
    }

    public function path(): string
    {
        return $this->directory . '/' . self::FILE_NAME;
    }

    public function exists(): bool
    {
        return is_file($this->path());
    }

    public function generate(bool $overwrite = false): KeyPair
    {
        if ($this->exists() && !$overwrite) {
            throw new RuntimeException('Demo key file already exists.');
        }

        if (!is_dir($this->directory) && !mkdir($this->directory, 0700, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Unable to create the demo key directory.');
        }

        $keyPair = KeyPair::generate(self::KEY_ID);
        $document = json_encode(
            [
                'key_id' => $keyPair->keyId,
                'keypair' => $keyPair->exportKeypairBase64(),
            ],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES,
        );

        if (file_put_contents($this->path(), $document . "\n", LOCK_EX) === false) {
            $keyPair->wipe();
            throw new RuntimeException('Unable to write the demo key file.');
        }

        chmod($this->path(), 0600);

        return $keyPair;
    }

    public function load(): KeyPair
    {
        if (!$this->exists()) {
            throw new RuntimeException('Demo key file is missing. Generate it locally first.');
        }

        $raw = file_get_contents($this->path());
        if ($raw === false) {
            throw new RuntimeException('Unable to read the demo key file.');
        }

        try {
            $parsed = json_decode($raw, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new RuntimeException('Demo key file is not valid JSON.');
        }

        if (
            !is_array($parsed)
            || !isset($parsed['key_id'], $parsed['keypair'])
            || !is_string($parsed['key_id'])
            || !is_string($parsed['keypair'])
        ) {
            throw new RuntimeException('Demo key file is malformed.');
        }

        return KeyPair::fromBase64Keypair($parsed['key_id'], $parsed['keypair']);
    }
}
