<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class LedgerController extends Controller
{
    public function __construct(
        private readonly AccountingService $accounting,
    ) {}

    public function index(Request $request): View
    {
        $accountId = $request->filled('account_id') ? (int) $request->input('account_id') : null;
        $fromDate = $request->filled('from_date') ? $request->string('from_date')->trim()->toString() : null;
        $toDate = $request->filled('to_date') ? $request->string('to_date')->trim()->toString() : null;

        $accounts = Account::query()
            ->where('is_header', false)
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_title', 'account_type']);

        $ledger = null;
        if ($accountId !== null && $accountId > 0) {
            $isPrint = $request->boolean('print');
            $ledger = $this->accounting->getAccountLedger(
                $accountId,
                $fromDate !== '' ? $fromDate : null,
                $toDate !== '' ? $toDate : null,
                ! $isPrint,
                100,
            );

            if ($isPrint) {
                return view('prints.report-ledger', [
                    'fromDate' => $fromDate,
                    'toDate' => $toDate,
                    ...$ledger,
                ]);
            }
        }

        if ($accountId === null) {
            $ledger = $this->accounting->getAllLedger($fromDate ?: null, $toDate ?: null);
        }

        return view('accounting.ledger', [
            'accounts' => $accounts,
            'accountId' => $accountId,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'ledger' => $ledger,
        ]);
    }
}
