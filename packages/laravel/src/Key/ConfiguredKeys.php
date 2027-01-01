<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Key;

use SecureFields\Exception\KeyException;
use SecureFields\Key\KeyPair;
use SecureFields\Key\KeyRing;
use SecureFields\Protocol;

/**
 * Loads backend keys from Laravel configuration.
 *
 * Combined keypairs stay on the server. This helper never returns secret
 * material to HTTP responses.
 */
final class ConfiguredKeys
{
    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
        private readonly string $basePath,
    ) {
    }

    /**
     * @return array{0: KeyRing, 1: KeyPair}
     */
    public function load(): array
    {
        $entries = $this->config['keys'] ?? [];
        if (!is_array($entries) || $entries === []) {
            throw new KeyException('No Secure Fields keys are configured.');
        }

        $ring = new KeyRing();
        $loaded = [];

        foreach ($entries as $keyId => $entry) {
            if (!is_string($keyId) || !Protocol::isValidKeyId($keyId)) {
                throw new KeyException('Configured key_id is invalid.');
            }

            if (!is_array($entry)) {
                throw new KeyException('Configured key entry is invalid.');
            }

            $keyPair = KeyPair::fromBase64Keypair(
                $keyId,
                $this->readKeypair($entry),
                $this->isRetired($entry),
            );
            $ring->add($keyPair);
            $loaded[$keyId] = $keyPair;
        }

        $activeKeyId = $this->config['active_key_id'] ?? null;
        if (!is_string($activeKeyId) || $activeKeyId === '' || !isset($loaded[$activeKeyId])) {
            throw new KeyException('Active Secure Fields key is not configured.');
        }

        $active = $loaded[$activeKeyId];
        if ($active->isRetired()) {
            throw new KeyException('Active Secure Fields key is retired.');
        }

        return [$ring, $active];
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function readKeypair(array $entry): string
    {
        $inline = $entry['keypair'] ?? null;
        $path = $entry['keypair_path'] ?? null;

        $hasInline = is_string($inline) && $inline !== '';
        $hasPath = is_string($path) && $path !== '';

        if ($hasInline && $hasPath) {
            throw new KeyException('Configure either keypair or keypair_path, not both.');
        }

        if ($hasInline) {
            return $inline;
        }

        if (!$hasPath) {
            throw new KeyException('Configured key is missing key material.');
        }

        $resolved = $this->resolvePath($path);
        if (!is_file($resolved) || !is_readable($resolved)) {
            throw new KeyException('Configured key file is not readable.');
        }

        $contents = file_get_contents($resolved);
        if ($contents === false) {
            throw new KeyException('Configured key file is not readable.');
        }

        $encoded = trim($contents);
        if ($encoded === '') {
            throw new KeyException('Configured key file is empty.');
        }

        return $encoded;
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function isRetired(array $entry): bool
    {
        return ($entry['retired'] ?? false) === true;
    }

    private function resolvePath(string $path): string
    {
        if ($path !== '' && ($path[0] === '/' || preg_match('/^[A-Za-z]:[\\\\\\/]/', $path) === 1)) {
            return $path;
        }

        return rtrim($this->basePath, '/\\') . DIRECTORY_SEPARATOR . $path;
    }
}
