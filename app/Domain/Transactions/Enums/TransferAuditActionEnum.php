<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Enums;

enum TransferAuditActionEnum: string
{
    case Requested = 'TRANSFER_REQUESTED';
    case Posted = 'TRANSFER_POSTED';
    case Approved = 'TRANSFER_APPROVED';
    case Rejected = 'TRANSFER_REJECTED';
}
