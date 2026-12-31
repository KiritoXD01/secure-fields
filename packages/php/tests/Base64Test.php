<?php

declare(strict_types=1);

namespace SecureFields\Tests;

use PHPUnit\Framework\TestCase;
use SecureFields\Encoding\Base64;
use SecureFields\Exception\InvalidPayloadException;

final class Base64Test extends TestCase
{
    public function testRoundTripUsesStandardAlphabetAndPadding(): void
    {
        $encoded = Base64::encode('secure-fields');
        self::assertSame('secure-fields', Base64::decode($encoded));
        self::assertMatchesRegularExpression('/^[A-Za-z0-9+\/]+=*$/', $encoded);
        self::assertSame(0, strlen($encoded) % 4);
    }

    public function testRejectsUrlSafeAlphabet(): void
    {
        $this->expectException(InvalidPayloadException::class);
        Base64::decode('abc-');
    }

    public function testRejectsMissingPadding(): void
    {
        $this->expectException(InvalidPayloadException::class);
        Base64::decode('YQ');
    }

    public function testRejectsLeftoverBits(): void
    {
        $this->expectException(InvalidPayloadException::class);
        Base64::decode('YR==');
    }
}
