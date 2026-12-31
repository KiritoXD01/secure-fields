<?php

declare(strict_types=1);

namespace SecureFields\Exception;

use RuntimeException;

/**
 * Client-side encryption failure. The message is generic and must not include
 * field values or key material.
 */
final class EncryptionException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('encryption_failed');
    }
}
