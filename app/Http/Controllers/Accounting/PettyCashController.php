<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Voucher;
use App\Services\AccountingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

final class PettyCashController extends Controller
{
    public function __construct(
        private readonly AccountingService $accounting,
    ) {}

    public function index(Request $request): View
    {
        $date = $request->string('date', now()->toDateString())->trim()->toString();
        if ($date === '') {
            $date = now()->toDateString();
        }
        $search = $request->string('search')->trim()->toString();

        $summary = $this->accounting->getCashbookSummary('PC', $date);

        if ($search !== '') {
            $needle = mb_strtolower($search);
            $summary['entries'] = $summary['entries']->filter(static function ($entry) use ($needle): bool {
                $contra = $entry->voucher?->entries->firstWhere('account_id', '!=', $entry->account_id);
                $haystack = mb_strtolower(implode(' ', [
                    (string) ($entry->voucher?->voucher_no ?? ''),
                    (string) ($entry->description ?? ''),
                    (string) ($contra?->account?->account_code ?? ''),
                    (string) ($contra?->account?->account_title ?? ''),
                ]));

                return str_contains($haystack, $needle);
            })->values();
        }

        if ($request->boolean('print')) {
            return view('prints.report-pcbook', [
                'bookTitle' => 'Petty Cash Book',
                'bookCode' => 'PCB',
                ...$summary,
            ]);
        }

        $editData = null;
        $editNo = $request->string('edit')->trim()->toString();
        if ($editNo !== '') {
            $editVoucher = Voucher::query()
                ->with('entries')
                ->where('voucher_no', $editNo)
                ->where('voucher_type', 'PC')
                ->first();
            if ($editVoucher) {
                $cashEntry = $editVoucher->entries->firstWhere('account_id', $summary['account']->id);
                $contraEntry = $editVoucher->entries->firstWhere('account_id', '!=', $summary['account']->id);
                if ($cashEntry && $contraEntry) {
                    $editData = [
                        'voucher_no' => $editVoucher->voucher_no,
                        'transaction_date' => $editVoucher->voucher_date->toDateString(),
                        'mode' => $cashEntry->entry_type === 'DR' ? 'RECEIPT' : 'PAYMENT',
                        'contra_account_id' => $contraEntry->account_id,
                        'amount' => $cashEntry->entry_type === 'DR' ? (float) $cashEntry->debit_amount : (float) $cashEntry->credit_amount,
                        'description' => (string) ($editVoucher->narration ?? ''),
                    ];
                }
            }
        }

        $accounts = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->where('id', '!=', $summary['account']->id)
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_title', 'account_type']);

        return view('accounting.pettycash', [
            'accounts' => $accounts,
            'search' => $search,
            'editData' => $editData,
            ...$summary,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_date' => ['required', 'date'],
            'mode' => ['required', Rule::in(['RECEIPT', 'PAYMENT'])],
            'contra_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $voucher = $this->accounting->recordCashbookEntry('PC', $validated, auth()->id());

            return redirect()
                ->route('pettycash.index', ['date' => $validated['transaction_date']])
                ->with('success', "Petty Cash entry {$voucher->voucher_no} recorded.");
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        if ($voucher->voucher_type !== 'PC') {
            return back()->with('error', 'Only Petty Cash (PCB) entries can be updated here.');
        }

        $validated = $request->validate([
            'transaction_date' => ['required', 'date'],
            'mode' => ['required', Rule::in(['RECEIPT', 'PAYMENT'])],
            'contra_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->accounting->updateCashbookEntry($voucher, 'PC', $validated, auth()->id());

            return redirect()
                ->route('pettycash.index', ['date' => $validated['transaction_date']])
                ->with('success', "Petty Cash entry {$voucher->voucher_no} updated.");
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        if ($voucher->voucher_type !== 'PC') {
            return back()->with('error', 'Only Petty Cash (PCB) entries can be deleted here.');
        }

        $date = $voucher->voucher_date->toDateString();
        $no = $voucher->voucher_no;
        $this->accounting->deleteVoucher($voucher);

        return redirect()
            ->route('pettycash.index', ['date' => $date])
            ->with('success', "Petty Cash entry {$no} deleted.");
    }
}
