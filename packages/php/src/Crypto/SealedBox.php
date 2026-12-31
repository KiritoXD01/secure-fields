<?php

declare(strict_types=1);

namespace SecureFields\Crypto;

use SecureFields\Exception\EncryptionException;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Protocol;

/**
 * Thin wrapper around libsodium sealed boxes. This class does not implement
 * cryptography itself.
 */
final class SealedBox
{
    public static function seal(string $plaintext, string $publicKey): string
    {
        if (strlen($publicKey) !== Protocol::PUBLIC_KEY_BYTES) {
            throw new EncryptionException();
        }

        try {
            return sodium_crypto_box_seal($plaintext, $publicKey);
        } catch (\SodiumException) {
            throw new EncryptionException();
        }
    }

    public static function open(string $ciphertext, string $keypair): string
    {
        if (strlen($keypair) !== Protocol::KEYPAIR_BYTES) {
            throw new InvalidPayloadException('decrypt_failed');
        }

        try {
            $opened = sodium_crypto_box_seal_open($ciphertext, $keypair);
        } catch (\SodiumException) {
            throw new InvalidPayloadException('decrypt_failed');
        }

        if ($opened === false) {
            throw new InvalidPayloadException('decrypt_failed');
        }

        return $opened;
    }
}
