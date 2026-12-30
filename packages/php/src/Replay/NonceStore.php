<?php

declare(strict_types=1);

namespace SecureFields\Replay;

/**
 * Optional application nonce uniqueness hook.
 *
 * Presence of this interface is not a default replay policy. CQ-06 and CQ-07
 * remain open. Expiry is freshness control, not replay detection.
 */
interface NonceStore
{
    /**
     * Return true if the nonce was unused and is now recorded.
     * Return false if the nonce was already seen.
     */
    public function remember(string $keyId, string $nonceBase64): bool;
}
