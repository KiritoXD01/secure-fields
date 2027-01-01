<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Tests\Support;

use SecureFields\Encryptor;
use SecureFields\Key\KeyPair;

trait EncryptsFixtures
{
    protected function encryptAccountNumber(KeyPair $keyPair, string $value = 'fake-account-0001'): string
    {
        return (new Encryptor())->encrypt(
            $value,
            'account_number',
            'checkout.account',
            $keyPair->publicKey(),
        );
    }
}
