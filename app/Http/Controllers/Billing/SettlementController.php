<?php

declare(strict_types=1);

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Voucher;
use App\Services\SettlementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

final class SettlementController extends Controller
{
    public function __construct(
        private readonly SettlementService $settlementService,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'party_id' => $request->integer('party_id') ?: null,
            'bank_account_id' => $request->integer('bank_account_id') ?: null,
            'date_from' => $request->string('date_from')->trim()->toString(),
            'date_to' => $request->string('date_to')->trim()->toString(),
        ];

        if ($request->boolean('print')) {
            $items = $this->settlementService->listAllForReport($filters);
            $breakdowns = [];
            foreach ($items as $item) {
                $breakdowns[$item->id] = $this->settlementService->extractBreakdown($item);
            }

            return view('prints.report-settlement', [
                'settlements' => $items,
                'breakdowns' => $breakdowns,
                'filters' => $filters,
            ]);
        }

        $settlements = $this->settlementService->listSettlements($filters);
        $breakdowns = [];
        foreach ($settlements as $item) {
            $breakdowns[$item->id] = $this->settlementService->extractBreakdown($item);
        }

        $parties = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->where('account_code', 'like', '1.1.3.%')
            ->orderBy('account_title')
            ->get(['id', 'account_code', 'account_title', 'is_srb_party', 'srb_percentage', 'wht_percentage']);

        $bankAccounts = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->where('account_code', 'like', '1.1.1.%')
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_title']);

        return view('billing.settlements', [
            'settlements' => $settlements,
            'breakdowns' => $breakdowns,
            'parties' => $parties,
            'bankAccounts' => $bankAccounts,
            'filters' => $filters,
        ]);
    }

    public function partySummary(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'party_id' => ['required', 'integer', 'exists:accounts,id'],
        ]);

        $summary = $this->settlementService->getPartyOutstanding((int) $validated['party_id']);

        return response()->json([
            'data' => $summary,
            'message' => 'Party outstanding summary loaded',
            'status' => true,
        ]);
    }

    public function calculate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'gross_amount' => ['required', 'numeric', 'min:0'],
            'srb_mode' => ['nullable', Rule::in(['inclusive', 'exclusive'])],
            'srb_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'srb_withheld_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'wht_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $calc = $this->settlementService->calculateSettlement($validated);

        return response()->json([
            'data' => $calc,
            'message' => 'Calculated',
            'status' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'party_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'bank_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'voucher_date' => ['required', 'date'],
            'cheque_no' => ['nullable', 'string', 'max:100'],
            'gross_amount' => ['required', 'numeric', 'min:0.01'],
            'srb_mode' => ['required', Rule::in(['inclusive', 'exclusive'])],
            'srb_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'srb_withheld_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'wht_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'narration' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $voucher = $this->settlementService->createSettlement($validated, (int) auth()->id());
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('settlements.show', $voucher->voucher_no)
            ->with('success', "Settlement {$voucher->voucher_no} posted successfully.");
    }

    public function show(Voucher $voucher): View
    {
        if ($voucher->voucher_type !== 'CV') {
            abort(404);
        }

        $voucher->loadMissing(['bankAccount', 'entries.account', 'updater']);
        $breakdown = $this->settlementService->extractBreakdown($voucher);

        return view('billing.settlement-show', [
            'voucher' => $voucher,
            'breakdown' => $breakdown,
        ]);
    }

    public function print(Voucher $voucher): View
    {
        if ($voucher->voucher_type !== 'CV') {
            abort(404);
        }

        $voucher->loadMissing(['bankAccount', 'entries.account', 'updater']);
        $breakdown = $this->settlementService->extractBreakdown($voucher);

        return view('prints.settlement', [
            'voucher' => $voucher,
            'breakdown' => $breakdown,
        ]);
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        if ($voucher->voucher_type !== 'CV') {
            abort(404);
        }

        $voucherNo = $voucher->voucher_no;
        $this->settlementService->deleteSettlement($voucher);

        return redirect()
            ->route('settlements.index')
            ->with('success', "Settlement {$voucherNo} deleted.");
    }
}
