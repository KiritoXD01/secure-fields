<?php

declare(strict_types=1);

namespace SecureFields\Tests\Support;

use SecureFields\Crypto\SealedBox;
use SecureFields\Encoding\Base64;
use SecureFields\Key\KeyPair;
use SecureFields\Protocol;

final class PayloadFactory
{
    /**
     * @param array<string, mixed> $innerOverrides
     * @param array<string, mixed> $outerOverrides
     */
    public static function sealCustom(
        KeyPair $keyPair,
        array $innerOverrides = [],
        array $outerOverrides = [],
        ?int $now = null,
    ): string {
        $now ??= time();
        $inner = array_merge([
            'version' => Protocol::VERSION,
            'algorithm' => Protocol::ALGORITHM,
            'key_id' => $keyPair->keyId,
            'field' => 'account_number',
            'purpose' => 'checkout.account',
            'iat' => $now,
            'exp' => $now + Protocol::EXPIRY_WINDOW_SECONDS,
            'nonce' => Base64::encode(random_bytes(Protocol::NONCE_BYTES)),
            'value' => 'fake-account-0001',
        ], $innerOverrides);

        $plaintext = json_encode($inner, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sealed = SealedBox::seal($plaintext, $keyPair->publicKeyBytes());

        $outer = array_merge([
            'version' => Protocol::VERSION,
            'algorithm' => Protocol::ALGORITHM,
            'key_id' => $keyPair->keyId,
            'ciphertext' => Base64::encode($sealed),
        ], $outerOverrides);

        return json_encode($outer, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function sealRawInner(KeyPair $keyPair, string $innerJson, ?string $outerKeyId = null): string
    {
        $sealed = SealedBox::seal($innerJson, $keyPair->publicKeyBytes());
        $outer = [
            'version' => Protocol::VERSION,
            'algorithm' => Protocol::ALGORITHM,
            'key_id' => $outerKeyId ?? $keyPair->keyId,
            'ciphertext' => Base64::encode($sealed),
        ];

        return json_encode($outer, JSON_THROW_ON_ERROR);
    }
}
