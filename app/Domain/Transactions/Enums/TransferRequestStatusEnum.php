<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Enums;

use App\Concerns\System\InteractWithEnums;

enum TransferRequestStatusEnum: string
{
    use InteractWithEnums;

    case PendingApproval = 'pending_approval';
    case Posted = 'posted';
    case Rejected = 'rejected';


    public function isTerminal(): bool
    {
        return match ($this) {
            self::Posted, self::Rejected => true,
            self::PendingApproval => false,
        };
    }
}
