<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Http\Controllers;

use App\Domain\Accounts\Contracts\AccountServiceInterface;
use App\Domain\Accounts\Models\Account;
use App\Domain\Transactions\Contracts\TransferServiceInterface;
use App\Domain\Transactions\Enums\TransferRequestStatusEnum;
use App\Domain\Transactions\Http\Requests\Transfers\RejectTransferRequest;
use App\Domain\Transactions\Http\Requests\Transfers\StoreTransferRequest;
use App\Domain\Transactions\Models\TransferRequest;
use App\Http\Controllers\Controller;
use App\Services\PesewasToCedis;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class TransferController extends Controller
{
    public function __construct(
        private readonly TransferServiceInterface $transfers,
        private readonly AccountServiceInterface $accounts,
    ) {}


    public function index(): View
    {
        Gate::authorize('viewAny', TransferRequest::class);

        return view('app.transactions.transfers.index', [
            'transfers' => $this->transfers->recent(),
        ]);
    }


    public function create(): View
    {
        Gate::authorize('create', TransferRequest::class);

        return view('app.transactions.transfers.create', [
            'sourceAccounts' => $this->accounts->customerFacingAccounts()
                ->mapWithKeys(fn (Account $account): array => [
                    $account->account_id => trim("{$account->account_number} {$account->primaryCif?->full_name}"),
                ])
                ->all(),
            // A fresh key per form render: a double submit replays, a new form is a new transfer.
            'idempotencyKey' => (string) Str::uuid(),
            'approvalThreshold' => PesewasToCedis::fromPesewas((int) config('mycro.banking.transfer_approval_threshold_pesewas')),
        ]);
    }


    public function store(StoreTransferRequest $request): RedirectResponse
    {
        $transfer = $this->transfers->request($request->toData());

        $message = $transfer->status === TransferRequestStatusEnum::Posted
            ? "Transfer posted. Reference {$transfer->ledger_reference}"
            : "Transfer submitted for approval. Reference {$transfer->reference}";

        return to_route('transactions.transfers.index')->with('success', $message);
    }


    public function pending(): View
    {
        Gate::authorize('viewAny', TransferRequest::class);

        return view('app.transactions.transfers.pending', [
            'transfers' => $this->transfers->pendingApproval(),
        ]);
    }


    public function approve(Request $request, TransferRequest $transfer): RedirectResponse
    {
        Gate::authorize('approve', $transfer);

        $transfer = $this->transfers->approve($transfer, (int) $request->user()->id);

        return back()->with('success', "Transfer approved and posted. Reference {$transfer->ledger_reference}");
    }


    public function reject(RejectTransferRequest $request, TransferRequest $transfer): RedirectResponse
    {
        $this->transfers->reject($transfer, (int) $request->user()->id, $request->reason());

        return back()->with('success', "Transfer {$transfer->reference} rejected.");
    }
}
