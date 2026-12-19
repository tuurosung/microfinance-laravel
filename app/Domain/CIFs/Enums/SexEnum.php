<?php

declare(strict_types=1);

namespace App\Domain\CIFs\Enums;

use App\Concerns\System\InteractWithEnums;

enum SexEnum: string
{
    use InteractWithEnums;

    case Male = 'male';
    case Female = 'female';
}
