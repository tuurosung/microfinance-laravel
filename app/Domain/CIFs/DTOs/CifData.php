<?php

declare(strict_types=1);

namespace App\Domain\CIFs\DTOs;

use App\Domain\CIFs\Enums\SexEnum;
use App\Domain\CIFs\Enums\TitleEnum;

final readonly class CifData
{
    public function __construct(
        public string $firstName,
        public string $otherNames,
        /** Y-m-d */
        public string $dateOfBirth,
        public SexEnum $sex,
        public string $phoneNumber,
        public string $residentialAddress,
        public int $makerId,
        public ?string $email = null,
        public ?TitleEnum $title = null,
        public ?string $secondaryPhone = null,
    ) {}


    /**
     * The name on official documents. Until the form collects it separately,
     * it is the first name followed by the other names.
     */
    public function officialName(): string
    {
        return "{$this->firstName} {$this->otherNames}";
    }
}
