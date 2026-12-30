<?php

declare(strict_types=1);

namespace SecureFields\Exception;

use RuntimeException;
use SecureFields\Protocol;

/**
 * Generic payload failure. The exception message never includes plaintext,
 * key material, or a failure-specific client reason.
 */
final class InvalidPayloadException extends RuntimeException
{
    public function __construct(
        private readonly string $failureClass = 'invalid_payload',
    ) {
        parent::__construct('invalid_payload');
    }

    /**
     * Coarse, non-sensitive class for server logs. Do not return this to clients.
     */
    public function failureClass(): string
    {
        return $this->failureClass;
    }

    public function clientStatus(): int
    {
        return Protocol::GENERIC_ERROR_STATUS;
    }

    public function clientBody(): string
    {
        return Protocol::GENERIC_ERROR_BODY;
    }
}
