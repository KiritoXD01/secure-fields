<?php

declare(strict_types=1);

namespace SecureFields\Http;

use SecureFields\Protocol;

/**
 * Temporary experimental generic client error. The body does not vary by cause.
 */
final class GenericError
{
    public static function status(): int
    {
        return Protocol::GENERIC_ERROR_STATUS;
    }

    public static function body(): string
    {
        return Protocol::GENERIC_ERROR_BODY;
    }

    /**
     * @return array{error: string}
     */
    public static function payload(): array
    {
        return ['error' => 'invalid_payload'];
    }
}
