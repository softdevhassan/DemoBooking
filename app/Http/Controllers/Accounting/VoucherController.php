<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Voucher;
use App\Services\AccountingService;
use App\Services\NumberingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

final class VoucherController extends Controller
{
    public function __construct(
        private readonly AccountingService $accounting,
        private readonly NumberingService $numbering,
    ) {}

    public function index(Request $request): View
    {
        $type = strtoupper($request->string('voucher_type')->trim()->toString());
        $fromDate = $request->string('from_date')->trim()->toString();
        $toDate = $request->string('to_date')->trim()->toString();
        $search = $request->string('search')->trim()->toString();

        $query = Voucher::query()
            ->with(['bankAccount', 'updater'])
            ->withCount('entries')
            ->orderByDesc('voucher_date')
            ->orderByDesc('id');

        if ($type !== '' && in_array($type, ['JV', 'CV', 'DV', 'CB', 'PC'], true)) {
            $query->where('voucher_type', $type);
        } else {
            $query->whereIn('voucher_type', ['JV', 'CV', 'DV']);
        }

        if ($fromDate !== '') {
            $query->whereDate('voucher_date', '>=', $fromDate);
        }
        if ($toDate !== '') {
            $query->whereDate('voucher_date', '<=', $toDate);
        }
        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(static function ($q) use ($term): void {
                $q->where('voucher_no', 'like', $term)
                    ->orWhere('narration', 'like', $term)
                    ->orWhere('cheque_no', 'like', $term);
            });
        }

        $vouchers = $query->paginate(100)->withQueryString();

        return view('accounting.vouchers', [
            'vouchers' => $vouchers,
            'voucherType' => $type,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $type = strtoupper($request->string('type', 'JV')->toString());
        if (! in_array($type, ['JV', 'CV', 'DV'], true)) {
            $type = 'JV';
        }

        $date = now()->toDateString();
        $nextNo = $this->numbering->nextVoucherNo($type, $date);

        $accounts = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_title', 'account_type']);

        $bankAccounts = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->where('account_code', 'like', '1.1.1.%')
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_title']);

        return view('accounting.voucher-form', [
            'voucher' => null,
            'voucherType' => $type,
            'nextVoucherNo' => $nextNo,
            'accounts' => $accounts,
            'bankAccounts' => $bankAccounts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'voucher_type' => ['required', Rule::in(['JV', 'CV', 'DV'])],
            'voucher_date' => ['required', 'date'],
            'voucher_no' => ['nullable', 'string', 'max:100', 'unique:vouchers,voucher_no'],
            'bank_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'cheque_no' => ['nullable', 'string', 'max:100'],
            'narration' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.account_id' => ['required', 'integer', 'exists:accounts,id'],
            'lines.*.debit_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $voucher = $this->accounting->createVoucher($validated, auth()->id());

            return redirect()
                ->route('vouchers.show', $voucher->voucher_no)
                ->with('success', "Voucher {$voucher->voucher_no} created.");
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function show(Request $request, Voucher $voucher): View
    {
        $voucher->load(['entries.account', 'bankAccount', 'updater']);

        if ($request->boolean('print')) {
            return view('prints.voucher', ['voucher' => $voucher]);
        }

        return view('accounting.voucher-show', ['voucher' => $voucher]);
    }

    public function edit(Voucher $voucher): View|RedirectResponse
    {
        if (! in_array($voucher->voucher_type, ['JV', 'CV', 'DV'], true)) {
            return redirect()
                ->route('vouchers.show', $voucher->voucher_no)
                ->with('error', 'Cashbook and Petty Cash vouchers can only be viewed or deleted from their books.');
        }

        $voucher->load(['entries.account', 'bankAccount']);

        $accounts = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_title', 'account_type']);

        $bankAccounts = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->where('account_code', 'like', '1.1.1.%')
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_title']);

        return view('accounting.voucher-form', [
            'voucher' => $voucher,
            'voucherType' => $voucher->voucher_type,
            'nextVoucherNo' => $voucher->voucher_no,
            'accounts' => $accounts,
            'bankAccounts' => $bankAccounts,
        ]);
    }

    public function update(Request $request, Voucher $voucher): RedirectResponse
    {
        $validated = $request->validate([
            'voucher_date' => ['required', 'date'],
            'bank_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'cheque_no' => ['nullable', 'string', 'max:100'],
            'narration' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.account_id' => ['required', 'integer', 'exists:accounts,id'],
            'lines.*.debit_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.credit_amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.amount' => ['nullable', 'numeric', 'min:0'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->accounting->updateVoucher($voucher, $validated, auth()->id());

            return redirect()
                ->route('vouchers.show', $voucher->voucher_no)
                ->with('success', "Voucher {$voucher->voucher_no} updated.");
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        $no = $voucher->voucher_no;
        $this->accounting->deleteVoucher($voucher);

        return redirect()
            ->route('vouchers.index')
            ->with('success', "Voucher {$no} deleted.");
    }

    public function print(Voucher $voucher): View
    {
        $voucher->load(['entries.account', 'bankAccount', 'updater']);

        return view('prints.voucher', ['voucher' => $voucher]);
    }

    public function batchPrint(Request $request): View
    {
        $selectedTypes = (array) $request->input('types', ['JV', 'CV', 'DV', 'CBH', 'PCB']);
        $voucherNosRaw = $request->string('voucher_nos')->trim()->toString();
        $fromDate = $request->string('from_date', now()->startOfMonth()->toDateString())->trim()->toString();
        $toDate = $request->string('to_date', now()->toDateString())->trim()->toString();

        if ($request->boolean('print')) {
            $query = Voucher::query()
                ->with(['entries.account', 'bankAccount'])
                ->orderBy('voucher_date')
                ->orderBy('voucher_no');

            $types = array_values(array_filter(array_map('strval', $selectedTypes)));
            if ($types !== []) {
                $query->where(function ($q) use ($types): void {
                    $standard = array_values(array_intersect($types, ['JV', 'CV', 'DV']));
                    if ($standard !== []) {
                        $q->orWhereIn('voucher_type', $standard);
                    }
                    if (in_array('CBH', $types, true)) {
                        $q->orWhere('voucher_type', 'CB');
                    }
                    if (in_array('PCB', $types, true)) {
                        $q->orWhere('voucher_type', 'PC');
                    }
                });
            }

            if ($voucherNosRaw !== '') {
                $nos = array_values(array_filter(array_map('trim', explode(',', $voucherNosRaw))));
                if ($nos !== []) {
                    $query->whereIn('voucher_no', $nos);
                }
            } else {
                if ($fromDate !== '') {
                    $query->whereDate('voucher_date', '>=', $fromDate);
                }
                if ($toDate !== '') {
                    $query->whereDate('voucher_date', '<=', $toDate);
                }
            }

            $vouchers = $query->limit(200)->get();

            return view('prints.print-vouchers', [
                'vouchers' => $vouchers,
                'chunks' => $vouchers->chunk(2),
            ]);
        }

        return view('accounting.voucher-batch-print', [
            'selectedTypes' => $selectedTypes,
            'voucherNos' => $voucherNosRaw,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }
}
