<?php

declare(strict_types=1);

namespace App\Domain\Accounts\Http\Controllers;

use App\Domain\Accounts\Contracts\AccountOpeningSessionInterface;
use App\Domain\Accounts\Contracts\AccountServiceInterface;
use App\Domain\Accounts\Enums\AccountMandateEnum;
use App\Domain\Accounts\Enums\AccountTypeEnum;
use App\Domain\Accounts\Http\Requests\StoreAccountRequest;
use App\Domain\Accounts\Models\Account;
use App\Domain\Transactions\Contracts\LedgerInterface;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(
        private readonly AccountServiceInterface $accounts,
        private readonly AccountOpeningSessionInterface $openingSession,
        private readonly LedgerInterface $ledger,
    ) {}


    public function index(): View
    {
        return view('app.accounts.index', [
            'accounts' => $this->accounts->customerFacingAccounts(),
        ]);
    }


    public function create(Request $request): View
    {
        return view('app.accounts.accounts.create', [
            'accountTypes' => AccountTypeEnum::options(),
            'mandateTypes' => AccountMandateEnum::options(),
            'accountOpeningSession' => $this->openingSession->createSession((string) $request->user()->id),
        ]);
    }


    public function store(StoreAccountRequest $request): RedirectResponse
    {
        $this->accounts->open($request->toData());

        return redirect()->back()->with('success', 'Account created successfully.');
    }


    public function show(Account $account): View
    {
        return view('app.accounts.accounts.view-account', [
            'account' => $account,
            'balances' => $this->ledger->balances($account),
        ]);
    }
}
