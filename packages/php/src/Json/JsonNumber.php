<?php

declare(strict_types=1);

namespace SecureFields\Json;

/**
 * A JSON number that retains the original token so integer checks do not
 * depend on PHP's json_decode() float conversion.
 */
final class JsonNumber
{
    public function __construct(
        public readonly string $token,
        public readonly int|float $value,
    ) {
    }

    public function integerValue(): ?int
    {
        if (is_int($this->value)) {
            return $this->value;
        }

        if (!is_finite($this->value) || floor($this->value) !== $this->value) {
            return null;
        }

        if ($this->value < (float) PHP_INT_MIN || $this->value > (float) PHP_INT_MAX) {
            return null;
        }

        return (int) $this->value;
    }
}
