<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Tests;

use SecureFields\Decryptor;
use SecureFields\Laravel\Facades\SecureFields;
use SecureFields\Laravel\SecureFieldsManager;

final class ServiceProviderTest extends TestCase
{
    public function testRegistersManagerAndFacade(): void
    {
        self::assertNotNull($this->app);
        self::assertInstanceOf(SecureFieldsManager::class, $this->app->make(SecureFieldsManager::class));
        self::assertSame('key_01', SecureFields::activeKeyId());
        self::assertSame(
            ['account_number' => 'checkout.account'],
            SecureFields::defaultProtectedFields(),
        );
    }

    public function testMergesPackageConfiguration(): void
    {
        self::assertTrue((bool) config('secure-fields.routes.public_key.enabled'));
        self::assertSame('secure-fields/public-key', config('secure-fields.routes.public_key.path'));
        self::assertIsArray(config('secure-fields.keys'));
    }

    public function testUsesPhpCoreDecryptor(): void
    {
        self::assertTrue(class_exists(Decryptor::class));
        self::assertSame('SecureFields\\Decryptor', Decryptor::class);
    }
}
