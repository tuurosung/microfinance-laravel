<?php

declare(strict_types=1);

namespace App\Domain\CIFs\Contracts;

interface CifNumberGeneratorInterface
{
    /**
     * Next sequential CIF number. Must be called inside the transaction
     * that inserts the CIF, so the lock is held until the insert commits.
     */
    public function next(): string;
}
