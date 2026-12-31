<?php

declare(strict_types=1);

namespace SecureFields\Tests;

use PHPUnit\Framework\TestCase;
use SecureFields\Decryptor;
use SecureFields\Encryptor;
use SecureFields\Exception\EncryptionException;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\FixedClock;
use SecureFields\Key\KeyPair;
use SecureFields\Key\KeyRing;
use SecureFields\Replay\InMemoryNonceStore;

final class EncryptDecryptTest extends TestCase
{
    public function testRoundTripReturnsUntrustedValue(): void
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

        $decrypted = (new Decryptor($ring, $clock))->decrypt(
            $payload,
            'account_number',
            'checkout.account',
        );

        self::assertSame('fake-account-0001', $decrypted->value);
        self::assertSame('account_number', $decrypted->field);
        self::assertSame('checkout.account', $decrypted->purpose);
        self::assertSame(1_735_689_600, $decrypted->iat);
        self::assertSame(1_735_689_900, $decrypted->exp);
        self::assertSame(24, strlen($decrypted->nonce));
    }

    public function testEmptyValueIsAllowed(): void
    {
        $clock = new FixedClock(1_735_689_600);
        $keyPair = KeyPair::generate('key_01');
        $ring = new KeyRing();
        $ring->add($keyPair);

        $payload = (new Encryptor($clock))->encrypt('', 'note', 'profile.note', $keyPair->publicKey());
        $decrypted = (new Decryptor($ring, $clock))->decrypt($payload, 'note', 'profile.note');

        self::assertSame('', $decrypted->value);
    }

    public function testEncryptorRequiresApplicationPurposeAndRejectsDoubleEncryption(): void
    {
        $keyPair = KeyPair::generate('key_01');
        $encryptor = new Encryptor(new FixedClock(1_735_689_600));

        $this->expectException(EncryptionException::class);
        $encryptor->encrypt('x', 'account_number', '', $keyPair->publicKey());
    }

    public function testEncryptorRefusesAlreadyEncryptedPayload(): void
    {
        $clock = new FixedClock(1_735_689_600);
        $keyPair = KeyPair::generate('key_01');
        $encryptor = new Encryptor($clock);
        $payload = $encryptor->encrypt('fake', 'account_number', 'checkout.account', $keyPair->publicKey());

        $this->expectException(EncryptionException::class);
        $encryptor->encrypt($payload, 'account_number', 'checkout.account', $keyPair->publicKey());
    }

    public function testGenericFailureDoesNotLeakPlaintextOrReason(): void
    {
        $clock = new FixedClock(1_735_689_600);
        $keyPair = KeyPair::generate('key_01');
        $ring = new KeyRing();
        $ring->add($keyPair);
        $payload = (new Encryptor($clock))->encrypt(
            'fake-secret-value',
            'account_number',
            'checkout.account',
            $keyPair->publicKey(),
        );

        try {
            (new Decryptor($ring, $clock))->decrypt($payload, 'other_field', 'checkout.account');
            self::fail('Expected validation failure');
        } catch (InvalidPayloadException $exception) {
            self::assertSame('invalid_payload', $exception->getMessage());
            self::assertStringNotContainsString('fake-secret-value', $exception->getMessage());
            self::assertStringNotContainsString('other_field', $exception->getMessage());
            self::assertSame(400, $exception->clientStatus());
            self::assertSame('{"error":"invalid_payload"}', $exception->clientBody());
        }
    }

    public function testOptionalNonceStoreRejectsReuseWithoutClaimingDefaultReplaySafety(): void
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

        $withoutStore = new Decryptor($ring, $clock);
        $withoutStore->decrypt($payload, 'account_number', 'checkout.account');
        $replayed = $withoutStore->decrypt($payload, 'account_number', 'checkout.account');
        self::assertSame('fake-account-0001', $replayed->value);

        $withStore = new Decryptor($ring, $clock, new InMemoryNonceStore());
        $withStore->decrypt($payload, 'account_number', 'checkout.account');
        $this->expectException(InvalidPayloadException::class);
        $withStore->decrypt($payload, 'account_number', 'checkout.account');
    }

    public function testKeyPairDebugInfoRedactsSecrets(): void
    {
        $keyPair = KeyPair::generate('key_01');
        $debug = $keyPair->__debugInfo();
        self::assertSame('[redacted]', $debug['secret']);
        self::assertArrayNotHasKey('keypair', $debug);
    }

    public function testPublicMetadataContainsNoPrivateMaterial(): void
    {
        $keyPair = KeyPair::generate('key_01');
        $metadata = $keyPair->publicMetadata();
        self::assertSame(['version', 'algorithm', 'key_id', 'public_key'], array_keys($metadata));
        self::assertSame(44, strlen($metadata['public_key']));
        self::assertStringNotContainsString($keyPair->exportKeypairBase64(), json_encode($metadata, JSON_THROW_ON_ERROR));
    }

    public function testWipeDropsSecretKeyMaterialWithoutExposingIt(): void
    {
        $keyPair = KeyPair::generate('key_01');
        self::assertSame(32, strlen($keyPair->secretKeyBytes()));
        self::assertSame(64, strlen($keyPair->keypairBytes()));

        $keyPair->wipe();

        self::assertSame('', $keyPair->secretKeyBytes());
        self::assertSame('', $keyPair->keypairBytes());
        self::assertSame('[redacted]', $keyPair->__debugInfo()['secret']);
    }
}
