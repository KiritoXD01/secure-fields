<?php

declare(strict_types=1);

namespace SecureFields\Encoding;

final class Utf8
{
    public static function isValid(string $bytes): bool
    {
        return mb_check_encoding($bytes, 'UTF-8');
    }

    public static function hasLeadingBom(string $bytes): bool
    {
        return str_starts_with($bytes, "\xEF\xBB\xBF");
    }

    public static function scalarCount(string $utf8): int
    {
        $count = preg_match_all('/./us', $utf8);

        return $count === false ? 0 : $count;
    }

    public static function codePoint(string $scalar): int
    {
        return mb_ord($scalar, 'UTF-8');
    }
}
