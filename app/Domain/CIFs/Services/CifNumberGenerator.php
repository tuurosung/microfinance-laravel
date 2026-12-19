<?php

declare(strict_types=1);

namespace App\Domain\CIFs\Services;

use App\Domain\CIFs\Contracts\CifNumberGeneratorInterface;
use App\Domain\CIFs\Models\Cif;

/**
 * CIF number format: CIF-{serial}, serial 8 digits, zero-padded, e.g. CIF-00000001.
 *
 * Soft-deleted CIFs are included: their numbers still hold the unique index
 * and must never be reissued. Ordered by the number itself, not created_at,
 * so two CIFs created in the same second cannot reorder the sequence.
 */
final class CifNumberGenerator implements CifNumberGeneratorInterface
{
    private const PREFIX = 'CIF-';
    private const SERIAL_WIDTH = 8;


    public function next(): string
    {
        $last = Cif::withTrashed()
            ->whereLike('cif_number', self::PREFIX . '%')
            ->lockForUpdate()
            ->orderByDesc('cif_number')
            ->value('cif_number');

        $nextSerial = $last ? ((int) substr($last, strlen(self::PREFIX))) + 1 : 1;

        return self::PREFIX . str_pad((string) $nextSerial, self::SERIAL_WIDTH, '0', STR_PAD_LEFT);
    }
}
