<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Http\Controllers;

use App\Domain\Accounts\Contracts\AccountOpeningSessionInterface;
use App\Domain\Accounts\Http\Requests\StoreInitialAccountInformationRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class AccountInformationController extends Controller
{
    public function __construct(
        private readonly AccountOpeningSessionInterface $openingSession,
    ) {}


    public function __invoke(StoreInitialAccountInformationRequest $request): RedirectResponse
    {
        try {
            $this->openingSession->storeAccountData((string) $request->user()->id, $request->toData());
        } catch (RuntimeException $exception) {
            return back()->withErrors($exception->getMessage());
        }

        return redirect()->route('deposit-accounts.add-cifs');
    }
}
