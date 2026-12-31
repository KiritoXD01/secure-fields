<?php

declare(strict_types=1);

namespace SecureFields;

use SecureFields\Crypto\SealedBox;
use SecureFields\Encoding\Base64;
use SecureFields\Exception\EncryptionException;
use SecureFields\Key\PublicKey;
use SecureFields\Payload\PayloadDetector;

/**
 * Builds an inner envelope and seals it with libsodium crypto_box_seal.
 *
 * The application must supply purpose. This class does not invent a default.
 */
final class Encryptor
{
    public function __construct(
        private readonly Clock $clock = new SystemClock(),
    ) {
    }

    public function encrypt(
        string $value,
        string $field,
        string $purpose,
        PublicKey $publicKey,
    ): string {
        if (!Protocol::isValidFieldName($field) || !Protocol::isValidPurpose($purpose)) {
            throw new EncryptionException();
        }

        if (!Encoding\Utf8::isValid($value)) {
            throw new EncryptionException();
        }

        if (PayloadDetector::looksLikeOuterPayload($value)) {
            throw new EncryptionException();
        }

        $iat = $this->clock->now();
        $exp = $iat + Protocol::EXPIRY_WINDOW_SECONDS;
        $nonce = Base64::encode(random_bytes(Protocol::NONCE_BYTES));

        $envelope = [
            'version' => Protocol::VERSION,
            'algorithm' => Protocol::ALGORITHM,
            'key_id' => $publicKey->keyId,
            'field' => $field,
            'purpose' => $purpose,
            'iat' => $iat,
            'exp' => $exp,
            'nonce' => $nonce,
            'value' => $value,
        ];

        try {
            $plaintext = json_encode($envelope, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\JsonException) {
            throw new EncryptionException();
        }

        if (strlen($plaintext) > Protocol::MAX_INNER_PLAINTEXT_BYTES) {
            throw new EncryptionException();
        }

        $sealed = SealedBox::seal($plaintext, $publicKey->bytes());
        if (strlen($sealed) < Protocol::SEAL_BYTES || strlen($sealed) > Protocol::MAX_SEALED_BOX_BYTES) {
            throw new EncryptionException();
        }

        $outer = [
            'version' => Protocol::VERSION,
            'algorithm' => Protocol::ALGORITHM,
            'key_id' => $publicKey->keyId,
            'ciphertext' => Base64::encode($sealed),
        ];

        try {
            $json = json_encode($outer, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\JsonException) {
            throw new EncryptionException();
        }

        if (strlen($json) > Protocol::MAX_OUTER_JSON_BYTES) {
            throw new EncryptionException();
        }

        return $json;
    }
}
