<?php

declare(strict_types=1);

namespace SecureFields\Laravel;

use Illuminate\Http\Request;
use SecureFields\Decryptor;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Exception\KeyException;
use SecureFields\Http\RequestDecryptor;
use SecureFields\Key\KeyPair;
use SecureFields\Laravel\Key\ConfiguredKeys;
use SecureFields\Payload\DecryptedField;

/**
 * Laravel application API over the framework-agnostic PHP core.
 *
 * Cryptography, key handling, decryption, and payload validation stay in
 * secure-fields/php. This class does not implement custom crypto.
 */
final class SecureFieldsManager
{
    private ?Decryptor $decryptor = null;

    private ?RequestDecryptor $requestDecryptor = null;

    private ?KeyPair $activeKey = null;

    /**
     * @param array<string, mixed> $config
     */
    public function __construct(
        private readonly array $config,
        private readonly string $basePath,
    ) {
    }

    public function decrypt(string $payload, string $field, string $purpose): DecryptedField
    {
        return $this->decryptor()->decrypt($payload, $field, $purpose);
    }

    /**
     * @param array<string, string> $expectedPurposes field name => purpose
     * @return array<string, DecryptedField>
     */
    public function decryptRequest(Request $request, array $expectedPurposes): array
    {
        $contentType = (string) $request->headers->get('Content-Type', '');

        return $this->requestDecryptor()->decryptProtectedFields(
            $request->getMethod(),
            $contentType,
            $request->getContent(),
            $expectedPurposes,
        );
    }

    /**
     * Decrypt protected fields and replace them on the request with recovered
     * values. Application validation still belongs in controller or form-request
     * code after this returns.
     *
     * @param array<string, string> $expectedPurposes field name => purpose
     * @return array<string, DecryptedField>
     */
    public function decryptAndReplace(Request $request, array $expectedPurposes): array
    {
        $decrypted = $this->decryptRequest($request, $expectedPurposes);
        $values = [];

        foreach ($decrypted as $field => $item) {
            $values[$field] = $item->value;
        }

        $request->merge($values);
        $request->attributes->set('secure_fields', $decrypted);

        return $decrypted;
    }

    /**
     * Experimental public-key metadata for the active key.
     *
     * @return array{version: string, algorithm: string, key_id: string, public_key: string}
     */
    public function publicMetadata(): array
    {
        return $this->activeKey()->publicMetadata();
    }

    public function activeKeyId(): string
    {
        return $this->activeKey()->keyId;
    }

    /**
     * @return array<string, string>
     */
    public function defaultProtectedFields(): array
    {
        $fields = $this->config['protected_fields'] ?? [];
        if (!is_array($fields)) {
            throw new InvalidPayloadException('invalid_configuration');
        }

        $normalized = [];
        foreach ($fields as $field => $purpose) {
            if (!is_string($field) || !is_string($purpose) || $field === '' || $purpose === '') {
                throw new InvalidPayloadException('invalid_configuration');
            }
            $normalized[$field] = $purpose;
        }

        return $normalized;
    }

    private function decryptor(): Decryptor
    {
        $this->bootKeys();

        return $this->decryptor ?? throw new InvalidPayloadException('keys_unavailable');
    }

    private function requestDecryptor(): RequestDecryptor
    {
        $this->bootKeys();

        return $this->requestDecryptor ?? throw new InvalidPayloadException('keys_unavailable');
    }

    private function activeKey(): KeyPair
    {
        $this->bootKeys();

        return $this->activeKey ?? throw new InvalidPayloadException('keys_unavailable');
    }

    private function bootKeys(): void
    {
        if ($this->decryptor !== null) {
            return;
        }

        try {
            [$ring, $active] = (new ConfiguredKeys($this->config, $this->basePath))->load();
        } catch (KeyException) {
            throw new InvalidPayloadException('keys_unavailable');
        }

        $this->activeKey = $active;
        $this->decryptor = new Decryptor($ring);
        $this->requestDecryptor = new RequestDecryptor($this->decryptor);
    }
}
