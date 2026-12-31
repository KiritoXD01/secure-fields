<?php

declare(strict_types=1);

namespace SecureFields\Encoding;

use SecureFields\Exception\InvalidPayloadException;

/**
 * Canonical RFC 4648 section 4 Base64 with required padding.
 */
final class Base64
{
    public static function encode(string $bytes): string
    {
        return base64_encode($bytes);
    }

    public static function decode(string $encoded): string
    {
        if ($encoded === '' || preg_match('/^[A-Za-z0-9+\/]+={0,2}$/', $encoded) !== 1) {
            throw new InvalidPayloadException('invalid_base64');
        }

        if (strlen($encoded) % 4 !== 0) {
            throw new InvalidPayloadException('invalid_base64');
        }

        $decoded = base64_decode($encoded, true);
        if ($decoded === false || base64_encode($decoded) !== $encoded) {
            throw new InvalidPayloadException('invalid_base64');
        }

        return $decoded;
    }

    public static function maxEncodedLengthForDecodedBytes(int $decodedBytes): int
    {
        return (int) (4 * ceil($decodedBytes / 3));
    }
}
