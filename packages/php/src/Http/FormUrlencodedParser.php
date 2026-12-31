<?php

declare(strict_types=1);

namespace SecureFields\Http;

use SecureFields\Exception\InvalidPayloadException;

/**
 * Parse application/x-www-form-urlencoded without PHP array syntax.
 *
 * Decoding follows the usual form rules: '+' becomes a space. Clients must
 * percent-encode Base64 '+' so it survives as '+'.
 */
final class FormUrlencodedParser
{
    /**
     * @return array<string, string>
     */
    public static function parse(string $body): array
    {
        if ($body === '') {
            return [];
        }

        $result = [];
        foreach (explode('&', $body) as $pair) {
            if ($pair === '') {
                continue;
            }

            $parts = explode('=', $pair, 2);
            $rawName = $parts[0];
            $rawValue = $parts[1] ?? '';

            $name = self::decode($rawName);
            $value = self::decode($rawValue);

            if ($name === '' || str_contains($name, '[') || str_contains($name, ']')) {
                throw new InvalidPayloadException('invalid_form');
            }

            if (array_key_exists($name, $result)) {
                throw new InvalidPayloadException('duplicate_parameter');
            }

            $result[$name] = $value;
        }

        return $result;
    }

    private static function decode(string $value): string
    {
        return rawurldecode(str_replace('+', ' ', $value));
    }
}
