<?php

declare(strict_types=1);

namespace SecureFields;

interface Clock
{
    public function now(): int;
}
