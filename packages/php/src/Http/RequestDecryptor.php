<?php

declare(strict_types=1);

namespace SecureFields\Http;

use SecureFields\Decryptor;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Json\JsonParser;
use SecureFields\Payload\DecryptedField;

/**
 * Framework-agnostic request helper for experimental JSON and form-urlencoded
 * representations. multipart/form-data is not supported.
 */
final class RequestDecryptor
{
    public function __construct(
        private readonly Decryptor $decryptor,
    ) {
    }

    /**
     * @param array<string, string> $expectedPurposes field name => purpose
     * @return array<string, DecryptedField>
     */
    public function decryptProtectedFields(
        string $method,
        string $contentType,
        string $body,
        array $expectedPurposes,
    ): array {
        $method = strtoupper($method);
        if (!in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            throw new InvalidPayloadException('invalid_method');
        }

        [$mediaType, $charset] = $this->parseContentType($contentType);
        if ($charset !== null && strtolower($charset) !== 'utf-8') {
            throw new InvalidPayloadException('invalid_charset');
        }

        return match ($mediaType) {
            'application/json' => $this->decryptJsonBody($body, $expectedPurposes),
            'application/x-www-form-urlencoded' => $this->decryptFormBody($body, $expectedPurposes),
            default => throw new InvalidPayloadException('unsupported_content_type'),
        };
    }

    /**
     * @param array<string, string> $expectedPurposes
     * @return array<string, DecryptedField>
     */
    private function decryptJsonBody(string $body, array $expectedPurposes): array
    {
        $request = (new JsonParser($body))->parseObject();
        $decrypted = [];

        foreach ($expectedPurposes as $field => $purpose) {
            if (!array_key_exists($field, $request)) {
                throw new InvalidPayloadException('missing_protected_field');
            }

            $member = $request[$field];
            if (!is_array($member) || array_is_list($member)) {
                throw new InvalidPayloadException('invalid_json_representation');
            }

            $outerJson = $this->encodeJsonValue($member);
            $decrypted[$field] = $this->decryptor->decrypt($outerJson, $field, $purpose);
        }

        return $decrypted;
    }

    /**
     * @param array<string, string> $expectedPurposes
     * @return array<string, DecryptedField>
     */
    private function decryptFormBody(string $body, array $expectedPurposes): array
    {
        $fields = FormUrlencodedParser::parse($body);
        $decrypted = [];

        foreach ($expectedPurposes as $field => $purpose) {
            if (!array_key_exists($field, $fields)) {
                throw new InvalidPayloadException('missing_protected_field');
            }

            $decrypted[$field] = $this->decryptor->decrypt($fields[$field], $field, $purpose);
        }

        return $decrypted;
    }

    /**
     * @return array{0: string, 1: string|null}
     */
    private function parseContentType(string $contentType): array
    {
        $parts = array_map('trim', explode(';', $contentType));
        $mediaType = strtolower($parts[0]);
        $charset = null;

        foreach (array_slice($parts, 1) as $parameter) {
            if (preg_match('/^charset=(.+)$/i', $parameter, $matches) === 1) {
                $charset = trim($matches[1], " \t\"'");
            }
        }

        return [$mediaType, $charset];
    }

    private function encodeJsonValue(mixed $value): string
    {
        if ($value instanceof \SecureFields\Json\JsonNumber) {
            return $value->token;
        }

        if (is_array($value)) {
            if (array_is_list($value)) {
                $items = array_map(fn (mixed $item): string => $this->encodeJsonValue($item), $value);

                return '[' . implode(',', $items) . ']';
            }

            $pairs = [];
            foreach ($value as $key => $item) {
                $pairs[] = json_encode((string) $key, JSON_THROW_ON_ERROR) . ':' . $this->encodeJsonValue($item);
            }

            return '{' . implode(',', $pairs) . '}';
        }

        try {
            return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\JsonException) {
            throw new InvalidPayloadException('invalid_json_representation');
        }
    }
}
