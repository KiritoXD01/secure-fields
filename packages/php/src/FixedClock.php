<?php

declare(strict_types=1);

namespace SecureFields;

final class FixedClock implements Clock
{
    public function __construct(
        private int $now,
    ) {
    }

    public function now(): int
    {
        return $this->now;
    }

    public function setNow(int $now): void
    {
        $this->now = $now;
    }
}
