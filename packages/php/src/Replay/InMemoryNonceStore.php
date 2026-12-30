<?php

declare(strict_types=1);

namespace SecureFields\Replay;

/**
 * In-memory uniqueness helper for tests and local experiments.
 *
 * This is not a production replay cache and does not define retention.
 */
final class InMemoryNonceStore implements NonceStore
{
    /**
     * @var array<string, true>
     */
    private array $seen = [];

    public function remember(string $keyId, string $nonceBase64): bool
    {
        $key = $keyId . "\0" . $nonceBase64;
        if (isset($this->seen[$key])) {
            return false;
        }

        $this->seen[$key] = true;

        return true;
    }
}
