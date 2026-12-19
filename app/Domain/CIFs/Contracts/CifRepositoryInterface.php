<?php

declare(strict_types=1);

namespace App\Domain\CIFs\Contracts;

use App\Domain\CIFs\DTOs\CifData;
use App\Domain\CIFs\Models\Cif;
use Illuminate\Database\Eloquent\Collection;

interface CifRepositoryInterface
{
    public function create(CifData $data, string $cifNumber): Cif;


    /**
     * @return Collection<int, Cif>
     */
    public function all(): Collection;
}
