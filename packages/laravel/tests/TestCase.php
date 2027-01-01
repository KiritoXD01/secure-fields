<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use SecureFields\Key\KeyPair;
use SecureFields\Laravel\SecureFieldsServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    protected KeyPair $keyPair;

    protected function setUp(): void
    {
        $this->keyPair = KeyPair::generate('key_01');

        parent::setUp();
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [SecureFieldsServiceProvider::class];
    }

    /**
     * @param \Illuminate\Foundation\Application $app
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('secure-fields.keys', [
            'key_01' => [
                'keypair' => $this->keyPair->exportKeypairBase64(),
                'retired' => false,
            ],
        ]);
        $app['config']->set('secure-fields.active_key_id', 'key_01');
        $app['config']->set('secure-fields.protected_fields', [
            'account_number' => 'checkout.account',
        ]);
    }
}
