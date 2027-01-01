<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Tests;

use Illuminate\Support\Facades\Artisan;
use SecureFields\Key\KeyPair;

final class GenerateKeyCommandTest extends TestCase
{
    public function testPrintsKeypairForBackendStorage(): void
    {
        $exit = Artisan::call('secure-fields:generate-key', ['key_id' => 'key_cmd']);
        $output = Artisan::output();

        self::assertSame(0, $exit);
        self::assertStringContainsString('key_id=key_cmd', $output);
        self::assertMatchesRegularExpression('/keypair=[A-Za-z0-9+\/=]+/', $output);
        self::assertStringContainsString('Do not commit it', $output);

        self::assertSame(1, preg_match('/keypair=(\S+)/', $output, $matches));
        $encoded = $matches[1] ?? null;
        self::assertIsString($encoded);
        $loaded = KeyPair::fromBase64Keypair('key_cmd', $encoded);
        self::assertSame('key_cmd', $loaded->keyId);
        $loaded->wipe();
    }

    public function testRejectsInvalidKeyId(): void
    {
        $exit = Artisan::call('secure-fields:generate-key', ['key_id' => 'bad key']);

        self::assertSame(1, $exit);
        self::assertStringNotContainsString('keypair=', Artisan::output());
    }
}
