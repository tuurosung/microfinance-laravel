<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Contracts;

use App\Domain\Accounts\DTOs\AccountOpeningDraft;
use RuntimeException;

/**
 * Short-lived, per-officer state for the multi-step account opening flow.
 */
interface AccountOpeningSessionInterface
{
    /**
     * Return the officer's session key, renewing its TTL, or start a new one.
     */
    public function createSession(string $userIdentifier): string;


    /**
     * @throws RuntimeException when the officer has no live session
     */
    public function storeAccountData(string $userIdentifier, AccountOpeningDraft $draft): void;


    public function getAccountData(string $userIdentifier): ?AccountOpeningDraft;


    public function deleteSession(string $userIdentifier): void;
}
