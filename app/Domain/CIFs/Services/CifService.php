<?php

declare(strict_types=1);

namespace App\Domain\CIFs\Services;

use App\Domain\CIFs\Contracts\CifNumberGeneratorInterface;
use App\Domain\CIFs\Contracts\CifRepositoryInterface;
use App\Domain\CIFs\Contracts\CifServiceInterface;
use App\Domain\CIFs\DTOs\CifData;
use App\Domain\CIFs\Models\Cif;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

final class CifService implements CifServiceInterface
{
    public function __construct(
        private readonly CifRepositoryInterface $cifs,
        private readonly CifNumberGeneratorInterface $cifNumbers,
    ) {}


    public function createNew(CifData $cifData): string
    {
        return DB::transaction(
            fn (): string => $this->cifs->create($cifData, $this->cifNumbers->next())->cif_id,
        );
    }


    public function allCifs(): Collection
    {
        return $this->cifs->all();
    }


    public function cifOptions(): array
    {
        return $this->allCifs()
            ->mapWithKeys(fn (Cif $cif): array => [$cif->cif_id => $cif->full_name])
            ->all();
    }
}
