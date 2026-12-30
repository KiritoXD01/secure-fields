<?php

declare(strict_types=1);

namespace SecureFields\Payload;

use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Json\JsonParser;
use SecureFields\Protocol;

final class PayloadDetector
{
    public static function looksLikeOuterPayload(string $value): bool
    {
        try {
            $parsed = (new JsonParser($value))->parse();
        } catch (InvalidPayloadException) {
            return false;
        }

        if (!is_array($parsed) || array_is_list($parsed)) {
            return false;
        }

        foreach (Protocol::OUTER_FIELDS as $field) {
            if (!array_key_exists($field, $parsed)) {
                return false;
            }
        }

        return true;
    }
}
