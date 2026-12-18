<?php

declare(strict_types= 1);

namespace App\Services;

final class PesewasToCedis
{
    public static function fromPesewas(int $pesewas): string
    {
        return number_format($pesewas / 100, 2);
    }

    public static function toPesewas(int $cedis): int
    {
        return (int) $cedis * 100;
    }


    /**
     * Exact cedis-to-pesewas conversion for validated decimal input such as
     * "10", "10.5" or "10.50". String arithmetic only: no float ever holds
     * the amount. Validate with `decimal:0,2` and `min:0` first.
     */
    public static function parseCedis(string $cedis): int
    {
        if (preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', trim($cedis), $parts) !== 1) {
            throw new \InvalidArgumentException("'{$cedis}' is not a non-negative cedi amount with at most two decimal places.");
        }

        return ((int) $parts[1]) * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }
}
