<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Tests;

final class PublicKeyRouteTest extends TestCase
{
    public function testServesPublicMetadataWithoutPrivateKey(): void
    {
        $response = $this->getJson('/secure-fields/public-key');

        $response->assertOk();
        $response->assertExactJson($this->keyPair->publicMetadata());
        $body = (string) $response->getContent();
        self::assertStringNotContainsString($this->keyPair->exportKeypairBase64(), $body);
        self::assertArrayNotHasKey('secret_key', $response->json());
        self::assertArrayNotHasKey('keypair', $response->json());
    }

    public function testFailsClosedWhenKeysAreMissing(): void
    {
        config([
            'secure-fields.keys' => [],
            'secure-fields.active_key_id' => null,
        ]);
        self::assertNotNull($this->app);
        $this->app->forgetInstance(\SecureFields\Laravel\SecureFieldsManager::class);

        $this->getJson('/secure-fields/public-key')
            ->assertStatus(400)
            ->assertExactJson(['error' => 'invalid_payload']);
    }
}
