<?php

declare(strict_types=1);

namespace SecureFields\Payload;

final class DecryptedField
{
    public function __construct(
        public readonly string $value,
        public readonly string $field,
        public readonly string $purpose,
        public readonly string $keyId,
        public readonly int $iat,
        public readonly int $exp,
        public readonly string $nonce,
    ) {
    }
}
