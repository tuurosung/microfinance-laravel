<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Enums;

use App\Domain\Shared\Enums\RoleEnum;

/**
 * Which roles may do what to a fund transfer. Role-to-ability facts live
 * here, not on RoleEnum.
 */
enum TransferPermissionEnum: string
{
    case View = 'view';
    case Create = 'create';
    case Decide = 'decide';


    /**
     * @return list<RoleEnum>
     */
    public function roles(): array
    {
        return match ($this) {
            self::View => [RoleEnum::Teller, RoleEnum::Supervisor, RoleEnum::Compliance],
            self::Create => [RoleEnum::Teller, RoleEnum::Supervisor],
            self::Decide => [RoleEnum::Supervisor],
        };
    }
}
