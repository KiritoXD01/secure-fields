<?php

declare(strict_types=1);

namespace SecureFields\Json;

use SecureFields\Encoding\Utf8;
use SecureFields\Exception\InvalidPayloadException;

/**
 * Strict JSON parser for experimental protocol version "1".
 *
 * PHP json_decode() keeps the last duplicate member and does not fail.
 * This parser rejects duplicate names, a leading BOM, invalid UTF-8,
 * unpaired UTF-16 surrogates, and trailing content.
 */
final class JsonParser
{
    private int $offset = 0;

    public function __construct(
        private readonly string $text,
    ) {
    }

    public function parse(): mixed
    {
        if ($this->text === '' || !Utf8::isValid($this->text) || Utf8::hasLeadingBom($this->text)) {
            throw new InvalidPayloadException('invalid_json');
        }

        $this->skipWhitespace();
        $value = $this->parseValue();
        $this->skipWhitespace();

        if ($this->offset !== strlen($this->text)) {
            throw new InvalidPayloadException('invalid_json');
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    public function parseObject(): array
    {
        $value = $this->parse();
        if (!is_array($value) || array_is_list($value)) {
            throw new InvalidPayloadException('invalid_json');
        }

        /** @var array<string, mixed> $value */
        return $value;
    }

    private function parseValue(): mixed
    {
        if ($this->offset >= strlen($this->text)) {
            throw new InvalidPayloadException('invalid_json');
        }

        $char = $this->text[$this->offset];

        return match ($char) {
            '{' => $this->parseObjectValue(),
            '[' => $this->parseArray(),
            '"' => $this->parseString(),
            't' => $this->parseLiteral('true', true),
            'f' => $this->parseLiteral('false', false),
            'n' => $this->parseLiteral('null', null),
            '-', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' => $this->parseNumber(),
            default => throw new InvalidPayloadException('invalid_json'),
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function parseObjectValue(): array
    {
        $this->expect('{');
        $this->skipWhitespace();

        $object = [];
        if ($this->peek() === '}') {
            $this->offset++;

            return $object;
        }

        while (true) {
            $this->skipWhitespace();
            if ($this->peek() !== '"') {
                throw new InvalidPayloadException('invalid_json');
            }

            $key = $this->parseString();
            if (array_key_exists($key, $object)) {
                throw new InvalidPayloadException('duplicate_member');
            }

            $this->skipWhitespace();
            $this->expect(':');
            $this->skipWhitespace();
            $object[$key] = $this->parseValue();
            $this->skipWhitespace();

            $next = $this->peek();
            if ($next === ',') {
                $this->offset++;
                continue;
            }
            if ($next === '}') {
                $this->offset++;
                break;
            }

            throw new InvalidPayloadException('invalid_json');
        }

        return $object;
    }

    /**
     * @return list<mixed>
     */
    private function parseArray(): array
    {
        $this->expect('[');
        $this->skipWhitespace();

        $array = [];
        if ($this->peek() === ']') {
            $this->offset++;

            return $array;
        }

        while (true) {
            $this->skipWhitespace();
            $array[] = $this->parseValue();
            $this->skipWhitespace();

            $next = $this->peek();
            if ($next === ',') {
                $this->offset++;
                continue;
            }
            if ($next === ']') {
                $this->offset++;
                break;
            }

            throw new InvalidPayloadException('invalid_json');
        }

        return $array;
    }

    private function parseString(): string
    {
        $this->expect('"');
        $result = '';
        $length = strlen($this->text);

        while ($this->offset < $length) {
            $char = $this->text[$this->offset];
            $this->offset++;

            if ($char === '"') {
                if (!Utf8::isValid($result)) {
                    throw new InvalidPayloadException('invalid_json');
                }

                return $result;
            }

            if ($char === '\\') {
                $result .= $this->parseEscape();
                continue;
            }

            $ord = ord($char);
            if ($ord < 0x20) {
                throw new InvalidPayloadException('invalid_json');
            }

            $result .= $char;
        }

        throw new InvalidPayloadException('invalid_json');
    }

    private function parseEscape(): string
    {
        if ($this->offset >= strlen($this->text)) {
            throw new InvalidPayloadException('invalid_json');
        }

        $char = $this->text[$this->offset];
        $this->offset++;

        return match ($char) {
            '"', '\\', '/' => $char,
            'b' => "\x08",
            'f' => "\x0C",
            'n' => "\n",
            'r' => "\r",
            't' => "\t",
            'u' => $this->parseUnicodeEscape(),
            default => throw new InvalidPayloadException('invalid_json'),
        };
    }

    private function parseUnicodeEscape(): string
    {
        $code = $this->readHex4();

        if ($code >= 0xD800 && $code <= 0xDBFF) {
            if (
                $this->offset + 1 >= strlen($this->text)
                || $this->text[$this->offset] !== '\\'
                || $this->text[$this->offset + 1] !== 'u'
            ) {
                throw new InvalidPayloadException('invalid_json');
            }
            $this->offset += 2;
            $low = $this->readHex4();
            if ($low < 0xDC00 || $low > 0xDFFF) {
                throw new InvalidPayloadException('invalid_json');
            }
            $codePoint = 0x10000 + (($code - 0xD800) << 10) + ($low - 0xDC00);

            return $this->encodeCodePoint($codePoint);
        }

        if ($code >= 0xDC00 && $code <= 0xDFFF) {
            throw new InvalidPayloadException('invalid_json');
        }

        return $this->encodeCodePoint($code);
    }

    private function readHex4(): int
    {
        if ($this->offset + 4 > strlen($this->text)) {
            throw new InvalidPayloadException('invalid_json');
        }

        $hex = substr($this->text, $this->offset, 4);
        if (preg_match('/^[0-9A-Fa-f]{4}$/', $hex) !== 1) {
            throw new InvalidPayloadException('invalid_json');
        }

        $this->offset += 4;

        return (int) hexdec($hex);
    }

    private function encodeCodePoint(int $codePoint): string
    {
        return mb_chr($codePoint, 'UTF-8');
    }

    private function parseNumber(): JsonNumber
    {
        $start = $this->offset;
        $length = strlen($this->text);

        if ($this->peek() === '-') {
            $this->offset++;
        }

        if ($this->offset >= $length) {
            throw new InvalidPayloadException('invalid_json');
        }

        if ($this->text[$this->offset] === '0') {
            $this->offset++;
        } elseif ($this->text[$this->offset] >= '1' && $this->text[$this->offset] <= '9') {
            $this->offset++;
            while ($this->offset < $length && ctype_digit($this->text[$this->offset])) {
                $this->offset++;
            }
        } else {
            throw new InvalidPayloadException('invalid_json');
        }

        if ($this->offset < $length && $this->text[$this->offset] === '.') {
            $this->offset++;
            if ($this->offset >= $length || !ctype_digit($this->text[$this->offset])) {
                throw new InvalidPayloadException('invalid_json');
            }
            while ($this->offset < $length && ctype_digit($this->text[$this->offset])) {
                $this->offset++;
            }
        }

        if ($this->offset < $length && ($this->text[$this->offset] === 'e' || $this->text[$this->offset] === 'E')) {
            $this->offset++;
            if ($this->offset < $length && ($this->text[$this->offset] === '+' || $this->text[$this->offset] === '-')) {
                $this->offset++;
            }
            if ($this->offset >= $length || !ctype_digit($this->text[$this->offset])) {
                throw new InvalidPayloadException('invalid_json');
            }
            while ($this->offset < $length && ctype_digit($this->text[$this->offset])) {
                $this->offset++;
            }
        }

        $token = substr($this->text, $start, $this->offset - $start);
        if (preg_match('/[.eE]/', $token) !== 1) {
            if ($token === '-0') {
                return new JsonNumber($token, 0);
            }
            if (filter_var($token, FILTER_VALIDATE_INT) !== false) {
                return new JsonNumber($token, (int) $token);
            }

            return new JsonNumber($token, (float) $token);
        }

        $value = (float) $token;
        if (!is_finite($value)) {
            throw new InvalidPayloadException('invalid_json');
        }

        return new JsonNumber($token, $value);
    }

    private function parseLiteral(string $literal, mixed $value): mixed
    {
        if (substr($this->text, $this->offset, strlen($literal)) !== $literal) {
            throw new InvalidPayloadException('invalid_json');
        }

        $this->offset += strlen($literal);

        return $value;
    }

    private function skipWhitespace(): void
    {
        $length = strlen($this->text);
        while ($this->offset < $length) {
            $char = $this->text[$this->offset];
            if ($char !== ' ' && $char !== "\t" && $char !== "\n" && $char !== "\r") {
                break;
            }
            $this->offset++;
        }
    }

    private function peek(): string
    {
        if ($this->offset >= strlen($this->text)) {
            throw new InvalidPayloadException('invalid_json');
        }

        return $this->text[$this->offset];
    }

    private function expect(string $char): void
    {
        if ($this->peek() !== $char) {
            throw new InvalidPayloadException('invalid_json');
        }

        $this->offset++;
    }
}
