<?php

declare(strict_types=1);

namespace SecureFields\Tests;

use PHPUnit\Framework\TestCase;
use SecureFields\Exception\InvalidPayloadException;
use SecureFields\Json\JsonNumber;
use SecureFields\Json\JsonParser;

final class JsonParserTest extends TestCase
{
    public function testParsesObjectAndPreservesNumberTokens(): void
    {
        $parsed = (new JsonParser('{"iat":1735689600.0,"name":"field"}'))->parseObject();

        self::assertInstanceOf(JsonNumber::class, $parsed['iat']);
        self::assertSame(1735689600, $parsed['iat']->integerValue());
        self::assertSame('field', $parsed['name']);
    }

    public function testRejectsDuplicateMemberNamesIncludingEscapes(): void
    {
        $this->expectException(InvalidPayloadException::class);
        (new JsonParser('{"field":"a","\\u0066ield":"b"}'))->parse();
    }

    public function testRejectsLeadingBom(): void
    {
        $this->expectException(InvalidPayloadException::class);
        (new JsonParser("\xEF\xBB\xBF{}"))->parse();
    }

    public function testRejectsTrailingContent(): void
    {
        $this->expectException(InvalidPayloadException::class);
        (new JsonParser('{} trailing'))->parse();
    }

    public function testRejectsUnpairedSurrogate(): void
    {
        $this->expectException(InvalidPayloadException::class);
        (new JsonParser('"\\uD800"'))->parse();
    }

    public function testRejectsArrayAsObject(): void
    {
        $this->expectException(InvalidPayloadException::class);
        (new JsonParser('[]'))->parseObject();
    }
}
