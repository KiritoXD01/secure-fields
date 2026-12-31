<?php

declare(strict_types=1);

namespace SecureFields\Examples\ClientServer;

final class HttpResult
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $status,
        public readonly array $headers,
        public readonly string $body,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function json(int $status, array $payload): self
    {
        return new self(
            $status,
            ['Content-Type' => 'application/json; charset=utf-8'],
            json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        );
    }

    public static function genericError(): self
    {
        return new self(
            400,
            ['Content-Type' => 'application/json; charset=utf-8'],
            '{"error":"invalid_payload"}',
        );
    }

    public static function text(int $status, string $body): self
    {
        return new self(
            $status,
            ['Content-Type' => 'text/plain; charset=utf-8'],
            $body,
        );
    }
}
