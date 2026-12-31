<?php

declare(strict_types=1);

namespace SecureFields;

/**
 * Experimental protocol version "1" constants.
 *
 * These values follow the recorded experimental specification. They are not a
 * frozen production protocol.
 */
final class Protocol
{
    public const VERSION = '1';

    public const ALGORITHM = 'crypto_box_seal';

    public const PUBLIC_KEY_BYTES = 32;

    public const SECRET_KEY_BYTES = 32;

    public const KEYPAIR_BYTES = 64;

    public const SEAL_BYTES = 48;

    public const NONCE_BYTES = 16;

    public const NONCE_BASE64_LENGTH = 24;

    public const MAX_INNER_PLAINTEXT_BYTES = 4096;

    public const MAX_SEALED_BOX_BYTES = 4144;

    public const MAX_OUTER_JSON_BYTES = 8192;

    public const MAX_KEY_ID_LENGTH = 64;

    public const MAX_FIELD_SCALARS = 128;

    public const MAX_PURPOSE_LENGTH = 64;

    public const EXPIRY_WINDOW_SECONDS = 300;

    public const CLOCK_SKEW_SECONDS = 60;

    public const MIN_TIMESTAMP = 0;

    public const MAX_TIMESTAMP = 9007199254740991; // 2^53 - 1

    public const GENERIC_ERROR_STATUS = 400;

    public const GENERIC_ERROR_BODY = '{"error":"invalid_payload"}';

    /**
     * @var list<string>
     */
    public const OUTER_FIELDS = ['version', 'algorithm', 'key_id', 'ciphertext'];

    /**
     * @var list<string>
     */
    public const INNER_FIELDS = [
        'version',
        'algorithm',
        'key_id',
        'field',
        'purpose',
        'iat',
        'exp',
        'nonce',
        'value',
    ];

    public static function isValidKeyId(string $keyId): bool
    {
        return $keyId !== ''
            && strlen($keyId) <= self::MAX_KEY_ID_LENGTH
            && preg_match('/^[A-Za-z0-9._-]+$/', $keyId) === 1;
    }

    public static function isValidPurpose(string $purpose): bool
    {
        return $purpose !== ''
            && strlen($purpose) <= self::MAX_PURPOSE_LENGTH
            && preg_match('/^[A-Za-z0-9._:-]+$/', $purpose) === 1;
    }

    public static function isValidFieldName(string $field): bool
    {
        if ($field === '' || !Encoding\Utf8::isValid($field)) {
            return false;
        }

        $length = Encoding\Utf8::scalarCount($field);
        if ($length < 1 || $length > self::MAX_FIELD_SCALARS) {
            return false;
        }

        $scalars = preg_split('//u', $field, -1, PREG_SPLIT_NO_EMPTY);
        if ($scalars === false) {
            return false;
        }

        foreach ($scalars as $scalar) {
            $code = Encoding\Utf8::codePoint($scalar);
            if ($code <= 0x1F || $code === 0x7F) {
                return false;
            }
        }

        return true;
    }
}
