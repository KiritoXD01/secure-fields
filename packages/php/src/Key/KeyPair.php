<?php

declare(strict_types=1);

namespace SecureFields\Key;

use SecureFields\Encoding\Base64;
use SecureFields\Exception\KeyException;
use SecureFields\Protocol;

/**
 * Backend key pair. The combined keypair and secret key must stay on trusted
 * backend infrastructure. Never send them to a browser.
 */
final class KeyPair
{
    private function __construct(
        public readonly string $keyId,
        private readonly string $publicKey,
        private ?string $secretKey,
        private ?string $keypair,
        private bool $retired = false,
    ) {
    }

    public static function generate(string $keyId): self
    {
        if (!Protocol::isValidKeyId($keyId)) {
            throw new KeyException('Invalid key_id.');
        }

        $keypair = sodium_crypto_box_keypair();

        return self::fromKeypairBytes($keyId, $keypair);
    }

    public static function fromKeypairBytes(string $keyId, string $keypair, bool $retired = false): self
    {
        if (!Protocol::isValidKeyId($keyId)) {
            throw new KeyException('Invalid key_id.');
        }

        if (strlen($keypair) !== Protocol::KEYPAIR_BYTES) {
            throw new KeyException('Combined keypair must be 64 raw bytes.');
        }

        return new self(
            $keyId,
            sodium_crypto_box_publickey($keypair),
            sodium_crypto_box_secretkey($keypair),
            $keypair,
            $retired,
        );
    }

    public static function fromBase64Keypair(string $keyId, string $encoded, bool $retired = false): self
    {
        $decoded = base64_decode($encoded, true);
        if ($decoded === false || base64_encode($decoded) !== $encoded) {
            throw new KeyException('Keypair encoding is invalid.');
        }

        return self::fromKeypairBytes($keyId, $decoded, $retired);
    }

    public function publicKey(): PublicKey
    {
        return new PublicKey($this->keyId, $this->publicKey);
    }

    public function publicKeyBytes(): string
    {
        return $this->publicKey;
    }

    public function secretKeyBytes(): string
    {
        return $this->secretKey ?? '';
    }

    public function keypairBytes(): string
    {
        return $this->keypair ?? '';
    }

    public function isRetired(): bool
    {
        return $this->retired;
    }

    public function retire(): void
    {
        $this->retired = true;
    }

    /**
     * Experimental public metadata document. CQ-20 remains open; this shape is
     * temporary so clients have a document to parse.
     *
     * @return array{version: string, algorithm: string, key_id: string, public_key: string}
     */
    public function publicMetadata(): array
    {
        return [
            'version' => Protocol::VERSION,
            'algorithm' => Protocol::ALGORITHM,
            'key_id' => $this->keyId,
            'public_key' => Base64::encode($this->publicKey),
        ];
    }

    /**
     * Export the combined keypair for backend secret storage only.
     * Do not log or commit this value.
     */
    public function exportKeypairBase64(): string
    {
        return Base64::encode($this->keypair ?? '');
    }

    public function wipe(): void
    {
        if ($this->secretKey !== null) {
            sodium_memzero($this->secretKey);
        }
        if ($this->keypair !== null) {
            sodium_memzero($this->keypair);
        }
        $this->secretKey = null;
        $this->keypair = null;
    }

    /**
     * @return array{key_id: string, retired: bool, secret: string}
     */
    public function __debugInfo(): array
    {
        return [
            'key_id' => $this->keyId,
            'retired' => $this->retired,
            'secret' => '[redacted]',
        ];
    }
}
