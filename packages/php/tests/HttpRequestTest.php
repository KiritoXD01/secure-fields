<?php

declare(strict_types=1);

namespace SecureFields\Tests;

use PHPUnit\Framework\TestCase;
use SecureFields\Decryptor;
use SecureFields\Encryptor;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\FixedClock;
use SecureFields\Http\GenericError;
use SecureFields\Http\RequestDecryptor;
use SecureFields\Key\KeyPair;
use SecureFields\Key\KeyRing;

final class HttpRequestTest extends TestCase
{
    public function testDecryptsJsonObjectMember(): void
    {
        [$requestDecryptor, $payload] = $this->encryptedFixture();
        $body = json_encode([
            'username' => 'alice',
            'account_number' => json_decode($payload, true, 512, JSON_THROW_ON_ERROR),
        ], JSON_THROW_ON_ERROR);

        $result = $requestDecryptor->decryptProtectedFields(
            'POST',
            'application/json; charset=utf-8',
            $body,
            ['account_number' => 'checkout.account'],
        );

        self::assertSame('fake-account-0001', $result['account_number']->value);
    }

    public function testRejectsJsonStringRepresentation(): void
    {
        [$requestDecryptor, $payload] = $this->encryptedFixture();
        $body = json_encode([
            'account_number' => $payload,
        ], JSON_THROW_ON_ERROR);

        $this->expectException(InvalidPayloadException::class);
        $requestDecryptor->decryptProtectedFields(
            'POST',
            'application/json',
            $body,
            ['account_number' => 'checkout.account'],
        );
    }

    public function testDecryptsFormUrlencodedJsonString(): void
    {
        [$requestDecryptor, $payload] = $this->encryptedFixture();
        $body = 'username=alice&account_number=' . rawurlencode($payload);

        $result = $requestDecryptor->decryptProtectedFields(
            'POST',
            'application/x-www-form-urlencoded',
            $body,
            ['account_number' => 'checkout.account'],
        );

        self::assertSame('fake-account-0001', $result['account_number']->value);
    }

    public function testRejectsMultipart(): void
    {
        [$requestDecryptor] = $this->encryptedFixture();
        $this->expectException(InvalidPayloadException::class);
        $requestDecryptor->decryptProtectedFields(
            'POST',
            'multipart/form-data; boundary=abc',
            'irrelevant',
            ['account_number' => 'checkout.account'],
        );
    }

    public function testRejectsGet(): void
    {
        [$requestDecryptor, $payload] = $this->encryptedFixture();
        $this->expectException(InvalidPayloadException::class);
        $requestDecryptor->decryptProtectedFields(
            'GET',
            'application/json',
            $payload,
            ['account_number' => 'checkout.account'],
        );
    }

    public function testGenericErrorBodyIsStable(): void
    {
        self::assertSame(400, GenericError::status());
        self::assertSame('{"error":"invalid_payload"}', GenericError::body());
    }

    /**
     * @return array{0: RequestDecryptor, 1: string}
     */
    private function encryptedFixture(): array
    {
        $clock = new FixedClock(1_735_689_600);
        $keyPair = KeyPair::generate('key_01');
        $ring = new KeyRing();
        $ring->add($keyPair);
        $payload = (new Encryptor($clock))->encrypt(
            'fake-account-0001',
            'account_number',
            'checkout.account',
            $keyPair->publicKey(),
        );

        return [new RequestDecryptor(new Decryptor($ring, $clock)), $payload];
    }
}
