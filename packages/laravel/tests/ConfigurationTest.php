<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Tests;

use SecureFields\Laravel\Facades\SecureFields;
use SecureFields\Laravel\Key\ConfiguredKeys;
use SecureFields\Laravel\Tests\Support\EncryptsFixtures;

final class ConfigurationTest extends TestCase
{
    use EncryptsFixtures;

    public function testLoadsKeypairFromBackendFile(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'sf-key-');
        self::assertNotFalse($path);
        file_put_contents($path, $this->keyPair->exportKeypairBase64() . "\n");

        try {
            [$ring, $active] = (new ConfiguredKeys([
                'keys' => [
                    'key_01' => [
                        'keypair_path' => $path,
                    ],
                ],
                'active_key_id' => 'key_01',
            ], sys_get_temp_dir()))->load();

            self::assertSame('key_01', $active->keyId);
            self::assertTrue($ring->hasAccepted('key_01'));
            self::assertSame($this->keyPair->publicMetadata(), $active->publicMetadata());
        } finally {
            @unlink($path);
        }
    }

    public function testRetiredKeysAreRejectedForDecryption(): void
    {
        $payload = $this->encryptAccountNumber($this->keyPair);

        config([
            'secure-fields.keys' => [
                'key_01' => [
                    'keypair' => $this->keyPair->exportKeypairBase64(),
                    'retired' => true,
                ],
                'key_02' => [
                    'keypair' => \SecureFields\Key\KeyPair::generate('key_02')->exportKeypairBase64(),
                    'retired' => false,
                ],
            ],
            'secure-fields.active_key_id' => 'key_02',
        ]);
        self::assertNotNull($this->app);
        $this->app->forgetInstance(\SecureFields\Laravel\SecureFieldsManager::class);

        $this->expectException(\SecureFields\Exception\InvalidPayloadException::class);
        SecureFields::decrypt($payload, 'account_number', 'checkout.account');
    }
}
