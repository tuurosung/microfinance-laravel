<?php

declare(strict_types=1);

namespace App\Domain\CIFs\Enums;

use App\Concerns\System\InteractWithEnums;

enum TitleEnum: string
{
    use InteractWithEnums;

    case Mr = 'mr';
    case Mrs = 'mrs';
    case Miss = 'miss';
    case Ms = 'ms';
    case Rev = 'rev';
}
