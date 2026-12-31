<?php

declare(strict_types=1);

namespace SecureFields\Examples\ClientServer\Tests;

use PHPUnit\Framework\TestCase;
use SecureFields\Encryptor;
use SecureFields\Examples\ClientServer\DemoApp;
use SecureFields\Examples\ClientServer\KeyStore;

final class DemoAppTest extends TestCase
{
    private string $directory;

    private KeyStore $store;

    private DemoApp $app;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/secure-fields-example-' . bin2hex(random_bytes(8));
        $this->store = new KeyStore($this->directory);
        $this->app = new DemoApp($this->store->generate());
    }

    protected function tearDown(): void
    {
        $path = $this->store->path();
        if (is_file($path)) {
            unlink($path);
        }
        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    public function testPublicKeyEndpointReturnsMetadataWithoutPrivateMaterial(): void
    {
        $result = $this->app->handle('GET', '/secure-fields/public-key', '', '');
        self::assertSame(200, $result->status);

        $metadata = json_decode($result->body, true, 8, JSON_THROW_ON_ERROR);
        self::assertIsArray($metadata);
        self::assertSame(['algorithm', 'key_id', 'public_key', 'version'], $this->sortedKeys($metadata));
        self::assertSame('1', $metadata['version']);
        self::assertSame('crypto_box_seal', $metadata['algorithm']);
        self::assertSame('key_01', $metadata['key_id']);
        self::assertArrayNotHasKey('keypair', $metadata);
        self::assertArrayNotHasKey('secret_key', $metadata);
        self::assertStringNotContainsString('keypair', $result->body);
    }

    public function testSubmitDecryptsProtectedJsonFieldAndKeepsPlaintextNote(): void
    {
        $payload = $this->encryptFixture('fake-account-0001');
        $body = json_encode([
            'note' => 'demo-note',
            'account_number' => json_decode($payload, true, 8, JSON_THROW_ON_ERROR),
        ], JSON_THROW_ON_ERROR);

        $result = $this->app->handle('POST', '/submit', 'application/json', $body);
        self::assertSame(200, $result->status);

        $decoded = json_decode($result->body, true, 8, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertSame('demo-note', $decoded['recovered']['note']);
        self::assertSame('fake-account-0001', $decoded['recovered']['account_number']);
        self::assertSame('demo-note', $decoded['received']['note']);
        self::assertIsArray($decoded['received']['account_number']);
        self::assertSame('crypto_box_seal', $decoded['received']['account_number']['algorithm']);
        self::assertArrayHasKey('ciphertext', $decoded['received']['account_number']);
        self::assertStringNotContainsString('fake-account-0001', json_encode($decoded['received'], JSON_THROW_ON_ERROR));
    }

    public function testSubmitDecryptsFormUrlencodedPayload(): void
    {
        $payload = $this->encryptFixture('fake-account-0001');
        $body = 'note=' . rawurlencode('demo-note') . '&account_number=' . rawurlencode($payload);

        $result = $this->app->handle('POST', '/submit', 'application/x-www-form-urlencoded', $body);
        self::assertSame(200, $result->status);

        $decoded = json_decode($result->body, true, 8, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        self::assertSame('fake-account-0001', $decoded['recovered']['account_number']);
        self::assertStringNotContainsString('fake-account-0001', json_encode($decoded['received']['account_number'], JSON_THROW_ON_ERROR));
    }

    public function testSubmitRejectsPlaintextProtectedField(): void
    {
        $body = json_encode([
            'note' => 'demo-note',
            'account_number' => 'fake-account-0001',
        ], JSON_THROW_ON_ERROR);

        $result = $this->app->handle('POST', '/submit', 'application/json', $body);
        self::assertSame(400, $result->status);
        self::assertSame('{"error":"invalid_payload"}', $result->body);
        self::assertStringNotContainsString('fake-account-0001', $result->body);
    }

    public function testSubmitRejectsGet(): void
    {
        $result = $this->app->handle('GET', '/submit', '', '');
        self::assertSame(405, $result->status);
    }

    public function testKeyFileIsOwnerReadableOnly(): void
    {
        $permissions = fileperms($this->store->path());
        self::assertNotFalse($permissions);
        self::assertSame(0600, $permissions & 0777);
        self::assertTrue($this->store->exists());
    }

    private function encryptFixture(string $value): string
    {
        $keyPair = $this->store->load();

        return (new Encryptor())->encrypt(
            $value,
            DemoApp::PROTECTED_FIELD,
            DemoApp::PURPOSE,
            $keyPair->publicKey(),
        );
    }

    /**
     * @param array<string, mixed> $value
     * @return list<string>
     */
    private function sortedKeys(array $value): array
    {
        $keys = array_keys($value);
        sort($keys);

        return $keys;
    }
}
