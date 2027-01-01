<?php

declare(strict_types=1);

namespace SecureFields\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
use SecureFields\Laravel\SecureFieldsManager;

/**
 * @method static \SecureFields\Payload\DecryptedField decrypt(string $payload, string $field, string $purpose)
 * @method static array<string, \SecureFields\Payload\DecryptedField> decryptRequest(\Illuminate\Http\Request $request, array<string, string> $expectedPurposes)
 * @method static array<string, \SecureFields\Payload\DecryptedField> decryptAndReplace(\Illuminate\Http\Request $request, array<string, string> $expectedPurposes)
 * @method static array{version: string, algorithm: string, key_id: string, public_key: string} publicMetadata()
 * @method static string activeKeyId()
 * @method static array<string, string> defaultProtectedFields()
 *
 * @see SecureFieldsManager
 */
final class SecureFields extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return SecureFieldsManager::class;
    }
}
