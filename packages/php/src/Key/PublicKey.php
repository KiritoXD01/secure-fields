<?php

declare(strict_types=1);

namespace SecureFields\Key;

use SecureFields\Encoding\Base64;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Exception\KeyException;
use SecureFields\Protocol;

final class PublicKey
{
    public function __construct(
        public readonly string $keyId,
        private readonly string $bytes,
    ) {
        if (!Protocol::isValidKeyId($keyId)) {
            throw new KeyException('Invalid key_id.');
        }

        if (strlen($bytes) !== Protocol::PUBLIC_KEY_BYTES) {
            throw new KeyException('Public key must be 32 raw bytes.');
        }
    }

    public static function fromBase64(string $keyId, string $encoded): self
    {
        try {
            $bytes = Base64::decode($encoded);
        } catch (InvalidPayloadException) {
            throw new KeyException('Public key encoding is invalid.');
        }

        return new self($keyId, $bytes);
    }

    public function bytes(): string
    {
        return $this->bytes;
    }

    public function toBase64(): string
    {
        return Base64::encode($this->bytes);
    }
}
