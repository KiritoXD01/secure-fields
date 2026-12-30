<?php

declare(strict_types=1);

namespace SecureFields;

use SecureFields\Crypto\SealedBox;
use SecureFields\Encoding\Base64;
use SecureFields\Encoding\Utf8;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Json\JsonNumber;
use SecureFields\Json\JsonParser;
use SecureFields\Key\KeyRing;
use SecureFields\Payload\DecryptedField;
use SecureFields\Replay\NonceStore;

/**
 * Validates and decrypts experimental version "1" payloads.
 *
 * Inner-envelope comparison is protocol validation, not AAD. Expiry is
 * freshness control, not replay detection.
 */
final class Decryptor
{
    public function __construct(
        private readonly KeyRing $keys,
        private readonly Clock $clock = new SystemClock(),
        private readonly ?NonceStore $nonceStore = null,
    ) {
    }

    public function decrypt(string $outerJson, string $expectedField, string $expectedPurpose): DecryptedField
    {
        if ($outerJson === '' || strlen($outerJson) > Protocol::MAX_OUTER_JSON_BYTES) {
            throw new InvalidPayloadException('oversized_or_missing');
        }

        if (!Protocol::isValidFieldName($expectedField) || !Protocol::isValidPurpose($expectedPurpose)) {
            throw new InvalidPayloadException('unexpected_context');
        }

        $outer = (new JsonParser($outerJson))->parseObject();
        $this->assertExactStringFields($outer, Protocol::OUTER_FIELDS);

        $version = $this->requireString($outer, 'version');
        if ($version !== Protocol::VERSION) {
            throw new InvalidPayloadException('unknown_version');
        }

        $algorithm = $this->requireString($outer, 'algorithm');
        if ($algorithm !== Protocol::ALGORITHM) {
            throw new InvalidPayloadException('unknown_algorithm');
        }

        $keyId = $this->requireString($outer, 'key_id');
        if (!Protocol::isValidKeyId($keyId)) {
            throw new InvalidPayloadException('malformed_key_id');
        }

        $keyPair = $this->keys->getAccepted($keyId);

        $ciphertextEncoded = $this->requireString($outer, 'ciphertext');
        if (strlen($ciphertextEncoded) > Base64::maxEncodedLengthForDecodedBytes(Protocol::MAX_SEALED_BOX_BYTES)) {
            throw new InvalidPayloadException('oversized_ciphertext');
        }

        $sealed = Base64::decode($ciphertextEncoded);
        $sealedLength = strlen($sealed);
        if ($sealedLength < Protocol::SEAL_BYTES || $sealedLength > Protocol::MAX_SEALED_BOX_BYTES) {
            throw new InvalidPayloadException('invalid_ciphertext_size');
        }

        $plaintext = SealedBox::open($sealed, $keyPair->keypairBytes());
        if (strlen($plaintext) > Protocol::MAX_INNER_PLAINTEXT_BYTES) {
            throw new InvalidPayloadException('oversized_plaintext');
        }

        if (!Utf8::isValid($plaintext) || Utf8::hasLeadingBom($plaintext)) {
            throw new InvalidPayloadException('invalid_inner_json');
        }

        $inner = (new JsonParser($plaintext))->parseObject();
        $this->assertInnerTypes($inner);

        $innerVersion = $this->requireString($inner, 'version');
        $innerAlgorithm = $this->requireString($inner, 'algorithm');
        $innerKeyId = $this->requireString($inner, 'key_id');
        if ($innerVersion !== $version || $innerAlgorithm !== $algorithm || $innerKeyId !== $keyId) {
            throw new InvalidPayloadException('inner_outer_mismatch');
        }

        $field = $this->requireString($inner, 'field');
        $purpose = $this->requireString($inner, 'purpose');
        if ($field !== $expectedField || $purpose !== $expectedPurpose) {
            throw new InvalidPayloadException('unexpected_context');
        }

        $iat = $this->requireTimestamp($inner, 'iat');
        $exp = $this->requireTimestamp($inner, 'exp');
        $this->assertFreshness($iat, $exp);

        $nonce = $this->requireString($inner, 'nonce');
        $this->assertNonce($nonce);

        if ($this->nonceStore !== null && !$this->nonceStore->remember($keyId, $nonce)) {
            throw new InvalidPayloadException('reused_nonce');
        }

        $value = $this->requireString($inner, 'value');

        return new DecryptedField($value, $field, $purpose, $keyId, $iat, $exp, $nonce);
    }

    /**
     * @param array<string, mixed> $object
     * @param list<string> $required
     */
    private function assertExactStringFields(array $object, array $required): void
    {
        $keys = array_keys($object);
        sort($keys);
        $expected = $required;
        sort($expected);
        if ($keys !== $expected) {
            throw new InvalidPayloadException('invalid_members');
        }

        foreach ($required as $field) {
            if (!is_string($object[$field])) {
                throw new InvalidPayloadException('invalid_types');
            }
        }
    }

    /**
     * @param array<string, mixed> $inner
     */
    private function assertInnerTypes(array $inner): void
    {
        $keys = array_keys($inner);
        sort($keys);
        $expected = Protocol::INNER_FIELDS;
        sort($expected);
        if ($keys !== $expected) {
            throw new InvalidPayloadException('invalid_members');
        }

        foreach (['version', 'algorithm', 'key_id', 'field', 'purpose', 'nonce', 'value'] as $field) {
            if (!is_string($inner[$field])) {
                throw new InvalidPayloadException('invalid_types');
            }
        }

        if (!$inner['iat'] instanceof JsonNumber || !$inner['exp'] instanceof JsonNumber) {
            throw new InvalidPayloadException('invalid_types');
        }

        if (!Protocol::isValidKeyId($inner['key_id'])) {
            throw new InvalidPayloadException('malformed_key_id');
        }

        if (!Protocol::isValidFieldName($inner['field']) || !Protocol::isValidPurpose($inner['purpose'])) {
            throw new InvalidPayloadException('invalid_inner_fields');
        }
    }

    /**
     * @param array<string, mixed> $object
     */
    private function requireString(array $object, string $field): string
    {
        $value = $object[$field] ?? null;
        if (!is_string($value)) {
            throw new InvalidPayloadException('invalid_types');
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $object
     */
    private function requireTimestamp(array $object, string $field): int
    {
        $value = $object[$field] ?? null;
        if (!$value instanceof JsonNumber) {
            throw new InvalidPayloadException('invalid_types');
        }

        $integer = $value->integerValue();
        if ($integer === null || $integer < Protocol::MIN_TIMESTAMP || $integer > Protocol::MAX_TIMESTAMP) {
            throw new InvalidPayloadException('invalid_timestamp');
        }

        return $integer;
    }

    private function assertFreshness(int $iat, int $exp): void
    {
        $window = $exp - $iat;
        $now = $this->clock->now();

        if (
            $exp <= $iat
            || $window < 1
            || $window > Protocol::EXPIRY_WINDOW_SECONDS
            || $iat > $now + Protocol::CLOCK_SKEW_SECONDS
            || $exp < $now - Protocol::CLOCK_SKEW_SECONDS
        ) {
            throw new InvalidPayloadException('expired_or_not_yet_valid');
        }
    }

    private function assertNonce(string $nonce): void
    {
        if (strlen($nonce) !== Protocol::NONCE_BASE64_LENGTH) {
            throw new InvalidPayloadException('invalid_nonce');
        }

        $decoded = Base64::decode($nonce);
        if (strlen($decoded) !== Protocol::NONCE_BYTES) {
            throw new InvalidPayloadException('invalid_nonce');
        }
    }
}
