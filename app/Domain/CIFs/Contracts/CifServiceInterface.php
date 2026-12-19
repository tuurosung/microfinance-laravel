<?php

declare(strict_types=1);

namespace App\Domain\CIFs\Contracts;

use App\Domain\CIFs\DTOs\CifData;
use App\Domain\CIFs\Models\Cif;
use Illuminate\Database\Eloquent\Collection;

interface CifServiceInterface
{
    /**
     * Create a new customer information file. Returns the CIF id.
     */
    public function createNew(CifData $cifData): string;


    /**
     * @return Collection<int, Cif>
     */
    public function allCifs(): Collection;


    /**
     * CIF id => full name, for pickers.
     *
     * @return array<string, string>
     */
    public function cifOptions(): array;
}
