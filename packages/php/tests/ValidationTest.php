<?php

declare(strict_types=1);

namespace SecureFields\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SecureFields\Decryptor;
use SecureFields\Encoding\Base64;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\FixedClock;
use SecureFields\Key\KeyPair;
use SecureFields\Key\KeyRing;
use SecureFields\Protocol;
use SecureFields\Tests\Support\PayloadFactory;

final class ValidationTest extends TestCase
{
    private FixedClock $clock;

    private KeyPair $keyPair;

    private Decryptor $decryptor;

    protected function setUp(): void
    {
        $this->clock = new FixedClock(1_735_689_600);
        $this->keyPair = KeyPair::generate('key_01');
        $ring = new KeyRing();
        $ring->add($this->keyPair);
        $this->decryptor = new Decryptor($ring, $this->clock);
    }

    public function testRejectsUnknownVersion(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, [], ['version' => '2'], $this->clock->now());
        $this->expectInvalid($payload);
    }

    public function testRejectsNumericVersion(): void
    {
        $payload = '{"version":1,"algorithm":"crypto_box_seal","key_id":"key_01","ciphertext":"YQ=="}';
        $this->expectInvalid($payload);
    }

    public function testRejectsUnknownAlgorithm(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, [], ['algorithm' => 'rot13'], $this->clock->now());
        $this->expectInvalid($payload);
    }

    public function testRejectsUnknownKey(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, ['key_id' => 'key_99'], ['key_id' => 'key_99'], $this->clock->now());
        $this->expectInvalid($payload);
    }

    public function testRejectsMalformedKeyId(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, [], ['key_id' => 'key/01'], $this->clock->now());
        $this->expectInvalid($payload);
    }

    public function testRejectsRetiredKey(): void
    {
        $this->keyPair->retire();
        $payload = PayloadFactory::sealCustom($this->keyPair, now: $this->clock->now());
        $this->expectInvalid($payload);
    }

    public function testRejectsInnerOuterMismatch(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, ['key_id' => 'key_02'], now: $this->clock->now());
        $this->expectInvalid($payload);
    }

    public function testRejectsFieldMismatch(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, now: $this->clock->now());
        $this->expectException(InvalidPayloadException::class);
        $this->decryptor->decrypt($payload, 'other_field', 'checkout.account');
    }

    public function testRejectsPurposeMismatch(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, now: $this->clock->now());
        $this->expectException(InvalidPayloadException::class);
        $this->decryptor->decrypt($payload, 'account_number', 'profile.account');
    }

    public function testRejectsExpiredPayload(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, [
            'iat' => $this->clock->now() - 400,
            'exp' => $this->clock->now() - 100,
        ], now: $this->clock->now());
        $this->expectInvalid($payload);
    }

    public function testRejectsOversizedExpiryWindow(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, [
            'exp' => $this->clock->now() + 301,
        ], now: $this->clock->now());
        $this->expectInvalid($payload);
    }

    public function testAcceptsPayloadInsideClockSkew(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, [
            'iat' => $this->clock->now() - 350,
            'exp' => $this->clock->now() - 50,
        ], now: $this->clock->now());

        $decrypted = $this->decryptor->decrypt($payload, 'account_number', 'checkout.account');
        self::assertSame('fake-account-0001', $decrypted->value);
    }

    public function testRejectsMissingPurpose(): void
    {
        $inner = [
            'version' => '1',
            'algorithm' => 'crypto_box_seal',
            'key_id' => 'key_01',
            'field' => 'account_number',
            'iat' => $this->clock->now(),
            'exp' => $this->clock->now() + 300,
            'nonce' => Base64::encode(random_bytes(16)),
            'value' => 'fake-account-0001',
        ];
        $this->expectInvalid(PayloadFactory::sealRawInner($this->keyPair, json_encode($inner, JSON_THROW_ON_ERROR)));
    }

    public function testRejectsExtraOriginMember(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, ['origin' => 'https://example.test'], now: $this->clock->now());
        $this->expectInvalid($payload);
    }

    /**
     * @return iterable<string, array{0: int}>
     */
    public static function invalidNonceLengths(): iterable
    {
        yield '15 bytes' => [15];
        yield '32 bytes' => [32];
    }

    #[DataProvider('invalidNonceLengths')]
    public function testRejectsWrongNonceLength(int $length): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, [
            'nonce' => Base64::encode(str_repeat('A', $length)),
        ], now: $this->clock->now());
        $this->expectInvalid($payload);
    }

    public function testRejectsUnpaddedNonce(): void
    {
        $nonce = rtrim(Base64::encode(random_bytes(16)), '=');
        $payload = PayloadFactory::sealCustom($this->keyPair, ['nonce' => $nonce], now: $this->clock->now());
        $this->expectInvalid($payload);
    }

    public function testRejectsQuotedTimestamp(): void
    {
        $inner = sprintf(
            '{"version":"1","algorithm":"crypto_box_seal","key_id":"key_01","field":"account_number","purpose":"checkout.account","iat":"%d","exp":%d,"nonce":"%s","value":"fake-account-0001"}',
            $this->clock->now(),
            $this->clock->now() + 300,
            Base64::encode(random_bytes(16)),
        );
        $this->expectInvalid(PayloadFactory::sealRawInner($this->keyPair, $inner));
    }

    public function testAcceptsIntegerValuedFloatTimestamp(): void
    {
        $inner = sprintf(
            '{"version":"1","algorithm":"crypto_box_seal","key_id":"key_01","field":"account_number","purpose":"checkout.account","iat":%d.0,"exp":%d.0,"nonce":"%s","value":"fake-account-0001"}',
            $this->clock->now(),
            $this->clock->now() + 300,
            Base64::encode(random_bytes(16)),
        );
        $decrypted = $this->decryptor->decrypt(
            PayloadFactory::sealRawInner($this->keyPair, $inner),
            'account_number',
            'checkout.account',
        );
        self::assertSame('fake-account-0001', $decrypted->value);
    }

    public function testRejectsDuplicateOuterMembers(): void
    {
        $this->expectInvalid('{"version":"1","version":"1","algorithm":"crypto_box_seal","key_id":"key_01","ciphertext":"YQ=="}');
    }

    public function testRejectsOversizedOuterPayload(): void
    {
        $this->expectInvalid(str_repeat('a', Protocol::MAX_OUTER_JSON_BYTES + 1));
    }

    public function testRejectsTamperedCiphertext(): void
    {
        $payload = PayloadFactory::sealCustom($this->keyPair, now: $this->clock->now());
        $decoded = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);
        $cipher = Base64::decode((string) $decoded['ciphertext']);
        $cipher[20] = $cipher[20] === "\x00" ? "\x01" : "\x00";
        $decoded['ciphertext'] = Base64::encode($cipher);
        $this->expectInvalid(json_encode($decoded, JSON_THROW_ON_ERROR));
    }

    public function testRejectsOversizedInnerPlaintext(): void
    {
        $inner = [
            'version' => '1',
            'algorithm' => 'crypto_box_seal',
            'key_id' => 'key_01',
            'field' => 'account_number',
            'purpose' => 'checkout.account',
            'iat' => $this->clock->now(),
            'exp' => $this->clock->now() + 300,
            'nonce' => Base64::encode(random_bytes(16)),
            'value' => str_repeat('a', 4096),
        ];
        $this->expectInvalid(PayloadFactory::sealRawInner($this->keyPair, json_encode($inner, JSON_THROW_ON_ERROR)));
    }

    public function testFailureMessagesStayGeneric(): void
    {
        try {
            $this->decryptor->decrypt('{"nope":true}', 'account_number', 'checkout.account');
            self::fail('Expected failure');
        } catch (InvalidPayloadException $exception) {
            self::assertSame('invalid_payload', $exception->getMessage());
            self::assertSame('{"error":"invalid_payload"}', $exception->clientBody());
        }
    }

    private function expectInvalid(string $payload): void
    {
        $this->expectException(InvalidPayloadException::class);
        $this->decryptor->decrypt($payload, 'account_number', 'checkout.account');
    }
}
