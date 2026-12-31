<?php

declare(strict_types=1);

namespace SecureFields\Key;

use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Protocol;

final class KeyRing
{
    /**
     * @var array<string, KeyPair>
     */
    private array $keys = [];

    public function add(KeyPair $keyPair): void
    {
        $this->keys[$keyPair->keyId] = $keyPair;
    }

    public function getAccepted(string $keyId): KeyPair
    {
        if (!Protocol::isValidKeyId($keyId) || !isset($this->keys[$keyId]) || $this->keys[$keyId]->isRetired()) {
            throw new InvalidPayloadException('unknown_key');
        }

        return $this->keys[$keyId];
    }

    public function hasAccepted(string $keyId): bool
    {
        return Protocol::isValidKeyId($keyId)
            && isset($this->keys[$keyId])
            && !$this->keys[$keyId]->isRetired();
    }
}
