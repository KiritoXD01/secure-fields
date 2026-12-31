<?php

declare(strict_types=1);

namespace SecureFields\Examples\ClientServer;

use SecureFields\Decryptor;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Http\FormUrlencodedParser;
use SecureFields\Http\RequestDecryptor;
use SecureFields\Json\JsonParser;
use SecureFields\Key\KeyPair;
use SecureFields\Key\KeyRing;

/**
 * Framework-free demo handler for the local client-server example.
 *
 * This is experimental sample code. It is not production-ready and does not
 * provide replay safety, origin binding, or PCI DSS compliance.
 */
final class DemoApp
{
    public const PURPOSE = 'demo.account';

    public const PROTECTED_FIELD = 'account_number';

    public const PLAINTEXT_FIELD = 'note';

    private readonly RequestDecryptor $requestDecryptor;

    public function __construct(
        private readonly KeyPair $keyPair,
    ) {
        $ring = new KeyRing();
        $ring->add($this->keyPair);
        $this->requestDecryptor = new RequestDecryptor(new Decryptor($ring));
    }

    public function handle(string $method, string $path, string $contentType, string $body): HttpResult
    {
        $method = strtoupper($method);

        if ($path === '/secure-fields/public-key' && $method === 'GET') {
            return HttpResult::json(200, $this->keyPair->publicMetadata());
        }

        if ($path === '/submit' && $method === 'POST') {
            return $this->submit($contentType, $body);
        }

        if ($path === '/secure-fields/public-key' || $path === '/submit') {
            return HttpResult::text(405, 'method_not_allowed');
        }

        return HttpResult::text(404, 'not_found');
    }

    private function submit(string $contentType, string $body): HttpResult
    {
        try {
            $decrypted = $this->requestDecryptor->decryptProtectedFields(
                'POST',
                $contentType,
                $body,
                [self::PROTECTED_FIELD => self::PURPOSE],
            );

            $received = $this->describeReceived($contentType, $body);
            $note = $this->readPlaintextNote($contentType, $body);
        } catch (InvalidPayloadException) {
            return HttpResult::genericError();
        }

        return HttpResult::json(200, [
            'received' => $received,
            'recovered' => [
                self::PLAINTEXT_FIELD => $note,
                self::PROTECTED_FIELD => $decrypted[self::PROTECTED_FIELD]->value,
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function describeReceived(string $contentType, string $body): array
    {
        $mediaType = strtolower(trim(explode(';', $contentType, 2)[0]));

        if ($mediaType === 'application/json') {
            $parsed = (new JsonParser($body))->parseObject();
            $account = $parsed[self::PROTECTED_FIELD] ?? null;
            if (!is_array($account) || array_is_list($account)) {
                throw new InvalidPayloadException('invalid_json_representation');
            }

            return [
                self::PLAINTEXT_FIELD => $this->optionalString($parsed[self::PLAINTEXT_FIELD] ?? ''),
                self::PROTECTED_FIELD => $account,
            ];
        }

        $fields = FormUrlencodedParser::parse($body);
        $payloadJson = $fields[self::PROTECTED_FIELD] ?? '';
        $payload = (new JsonParser($payloadJson))->parseObject();

        return [
            self::PLAINTEXT_FIELD => $fields[self::PLAINTEXT_FIELD] ?? '',
            self::PROTECTED_FIELD => $payload,
        ];
    }

    private function readPlaintextNote(string $contentType, string $body): string
    {
        $mediaType = strtolower(trim(explode(';', $contentType, 2)[0]));

        if ($mediaType === 'application/json') {
            $parsed = (new JsonParser($body))->parseObject();

            return $this->optionalString($parsed[self::PLAINTEXT_FIELD] ?? '');
        }

        $fields = FormUrlencodedParser::parse($body);

        return $fields[self::PLAINTEXT_FIELD] ?? '';
    }

    private function optionalString(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (!is_string($value)) {
            throw new InvalidPayloadException('invalid_plaintext_field');
        }

        return $value;
    }
}
