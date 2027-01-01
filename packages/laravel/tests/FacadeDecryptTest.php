<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Tests;

use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Laravel\Facades\SecureFields;
use SecureFields\Laravel\Tests\Support\EncryptsFixtures;

final class FacadeDecryptTest extends TestCase
{
    use EncryptsFixtures;

    public function testDecryptsPayloadThroughPhpCore(): void
    {
        $payload = $this->encryptAccountNumber($this->keyPair);

        $decrypted = SecureFields::decrypt($payload, 'account_number', 'checkout.account');

        self::assertSame('fake-account-0001', $decrypted->value);
        self::assertSame('account_number', $decrypted->field);
        self::assertSame('checkout.account', $decrypted->purpose);
    }

    public function testRejectsUnknownVersion(): void
    {
        $payload = json_decode($this->encryptAccountNumber($this->keyPair), true, 512, JSON_THROW_ON_ERROR);
        $payload['version'] = '999';

        $this->expectException(InvalidPayloadException::class);
        SecureFields::decrypt(json_encode($payload, JSON_THROW_ON_ERROR), 'account_number', 'checkout.account');
    }

    public function testPublicMetadataMatchesCore(): void
    {
        self::assertSame($this->keyPair->publicMetadata(), SecureFields::publicMetadata());
    }
}
