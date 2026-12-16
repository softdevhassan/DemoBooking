<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\LedgerEntry;
use App\Models\PartyBill;
use App\Models\Voucher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class SettlementService
{
    public function __construct(
        private readonly NumberingService $numbering,
        private readonly SrbService $srbService,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listSettlements(array $filters): LengthAwarePaginator
    {
        $query = $this->baseSettlementQuery($filters);

        return $query->paginate(100)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listAllForReport(array $filters): Collection
    {
        return $this->baseSettlementQuery($filters)->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function getPartyOutstanding(int $partyId): array
    {
        $party = Account::query()->findOrFail($partyId);

        $totalBilled = (float) PartyBill::query()->where('party_id', $partyId)->sum('grand_total');
        $totalDebit = (float) LedgerEntry::query()->where('account_id', $partyId)->sum('debit_amount');
        $totalCredit = (float) LedgerEntry::query()->where('account_id', $partyId)->sum('credit_amount');
        $outstanding = round($totalDebit - $totalCredit, 2);

        $recentBills = PartyBill::query()
            ->where('party_id', $partyId)
            ->orderByDesc('bill_date')
            ->limit(10)
            ->get(['id', 'bill_no', 'bill_date', 'grand_total']);

        return [
            'party' => [
                'id' => $party->id,
                'account_code' => $party->account_code,
                'account_title' => $party->account_title,
                'is_srb_party' => $party->is_srb_party,
                'srb_percentage' => (float) $party->srb_percentage,
                'wht_percentage' => (float) $party->wht_percentage,
            ],
            'total_billed' => round($totalBilled, 2),
            'total_debit' => round($totalDebit, 2),
            'total_credit' => round($totalCredit, 2),
            'outstanding_balance' => $outstanding,
            'recent_bills' => $recentBills,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array{gross_amount: float, srb_mode: string, srb_rate: float, srb_withheld_pct: float, srb_amount: float, wht_rate: float, wht_amount: float, net_cheque: float}
     */
    public function calculateSettlement(array $input): array
    {
        $gross = round((float) ($input['gross_amount'] ?? 0), 2);
        $srbMode = ($input['srb_mode'] ?? 'inclusive') === 'exclusive' ? 'exclusive' : 'inclusive';
        $srbRate = round((float) ($input['srb_rate'] ?? 15.0), 2);
        $srbWithheldPct = round((float) ($input['srb_withheld_pct'] ?? 20.0), 2);
        $whtRate = round((float) ($input['wht_rate'] ?? 7.0), 2);

        $fullSrb = 0.0;
        if ($srbRate > 0 && $gross > 0) {
            if ($srbMode === 'inclusive') {
                $base = $gross / (1 + ($srbRate / 100));
                $fullSrb = $gross - $base;
            } else {
                $fullSrb = $gross * ($srbRate / 100);
            }
        }

        $srbAmount = round($fullSrb * ($srbWithheldPct / 100), 2);
        $whtAmount = round($gross * ($whtRate / 100), 2);
        $netCheque = round($gross - $srbAmount - $whtAmount, 2);

        return [
            'gross_amount' => $gross,
            'srb_mode' => $srbMode,
            'srb_rate' => $srbRate,
            'srb_withheld_pct' => $srbWithheldPct,
            'srb_amount' => $srbAmount,
            'wht_rate' => $whtRate,
            'wht_amount' => $whtAmount,
            'net_cheque' => $netCheque,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createSettlement(array $data, int $userId): Voucher
    {
        return DB::transaction(function () use ($data, $userId): Voucher {
            $party = Account::query()->findOrFail((int) $data['party_account_id']);
            $bank = Account::query()->findOrFail((int) $data['bank_account_id']);

            $calc = $this->calculateSettlement($data);
            if ($calc['gross_amount'] <= 0 || $calc['net_cheque'] < 0) {
                throw new \InvalidArgumentException('Settlement amounts are invalid: net cheque cannot be negative.');
            }

            $srbAccountId = Account::query()->where('account_code', '4.2.1')->value('id');
            $whtAccountId = Account::query()->where('account_code', '4.2.2')->value('id');

            $voucherDate = (string) $data['voucher_date'];
            $voucherNo = $this->numbering->nextVoucherNo('CV', $voucherDate);
            $chequeNo = ! empty($data['cheque_no']) ? trim((string) $data['cheque_no']) : null;

            $narration = trim((string) ($data['narration'] ?? ''));
            if ($narration === '') {
                $narration = sprintf(
                    'Corporate settlement from %s (Gross: %s, SRB %s%%/%s%%: %s, WHT %s%%: %s, Net: %s)',
                    $party->account_title,
                    number_format($calc['gross_amount'], 2),
                    $calc['srb_rate'],
                    $calc['srb_withheld_pct'],
                    number_format($calc['srb_amount'], 2),
                    $calc['wht_rate'],
                    number_format($calc['wht_amount'], 2),
                    number_format($calc['net_cheque'], 2),
                );
            }

            $voucher = Voucher::query()->create([
                'voucher_no' => $voucherNo,
                'voucher_date' => $voucherDate,
                'voucher_type' => 'CV',
                'narration' => $narration,
                'total_debit' => $calc['gross_amount'],
                'total_credit' => $calc['gross_amount'],
                'bank_account_id' => $bank->id,
                'cheque_no' => $chequeNo,
                'updated_by' => $userId,
            ]);

            $baseDesc = 'Settlement CV '.$voucherNo.($chequeNo ? ' (Chq: '.$chequeNo.')' : '');

            // 1. Credit Party Account (gross_amount)
            LedgerEntry::query()->create([
                'transaction_date' => $voucherDate,
                'transaction_type' => 'CV',
                'transaction_by_id' => $voucher->id,
                'account_id' => $party->id,
                'voucher_id' => $voucher->id,
                'debit_amount' => 0.00,
                'credit_amount' => $calc['gross_amount'],
                'entry_type' => 'CR',
                'description' => $baseDesc.' - Gross Settlement',
                'updated_by' => $userId,
            ]);

            // 2. Debit Bank Account (net_cheque)
            if ($calc['net_cheque'] > 0) {
                LedgerEntry::query()->create([
                    'transaction_date' => $voucherDate,
                    'transaction_type' => 'CV',
                    'transaction_by_id' => $voucher->id,
                    'account_id' => $bank->id,
                    'voucher_id' => $voucher->id,
                    'debit_amount' => $calc['net_cheque'],
                    'credit_amount' => 0.00,
                    'entry_type' => 'DR',
                    'description' => $baseDesc.' - Net Cheque Received',
                    'updated_by' => $userId,
                ]);
            }

            // 3. Debit 4.2.1 SRB Sales Tax Withheld
            if ($calc['srb_amount'] > 0 && $srbAccountId) {
                LedgerEntry::query()->create([
                    'transaction_date' => $voucherDate,
                    'transaction_type' => 'CV',
                    'transaction_by_id' => $voucher->id,
                    'account_id' => $srbAccountId,
                    'voucher_id' => $voucher->id,
                    'debit_amount' => $calc['srb_amount'],
                    'credit_amount' => 0.00,
                    'entry_type' => 'DR',
                    'description' => sprintf('%s - SRB Withheld (%s, %s%% of %s%%)', $baseDesc, $calc['srb_mode'], $calc['srb_withheld_pct'], $calc['srb_rate']),
                    'updated_by' => $userId,
                ]);
            }

            // 4. Debit 4.2.2 Income Tax WHT
            if ($calc['wht_amount'] > 0 && $whtAccountId) {
                LedgerEntry::query()->create([
                    'transaction_date' => $voucherDate,
                    'transaction_type' => 'CV',
                    'transaction_by_id' => $voucher->id,
                    'account_id' => $whtAccountId,
                    'voucher_id' => $voucher->id,
                    'debit_amount' => $calc['wht_amount'],
                    'credit_amount' => 0.00,
                    'entry_type' => 'DR',
                    'description' => sprintf('%s - Income Tax WHT (%s%%)', $baseDesc, $calc['wht_rate']),
                    'updated_by' => $userId,
                ]);
            }

            return $voucher->fresh(['bankAccount', 'entries.account']);
        });
    }

    public function deleteSettlement(Voucher $voucher): void
    {
        DB::transaction(function () use ($voucher): void {
            LedgerEntry::query()->where('voucher_id', $voucher->id)->delete();
            $voucher->delete();
        });
    }

    /**
     * Extracts structured breakdown (party, bank, gross, net_cheque, srb, wht) from a CV voucher's ledger entries.
     *
     * @return array<string, mixed>
     */
    public function extractBreakdown(Voucher $voucher): array
    {
        $entries = $voucher->entries;
        $partyEntry = $entries->first(fn (LedgerEntry $e): bool => $e->entry_type === 'CR');
        $bankEntry = $entries->first(fn (LedgerEntry $e): bool => $e->entry_type === 'DR' && $e->account_id === $voucher->bank_account_id);
        $srbEntry = $entries->first(fn (LedgerEntry $e): bool => $e->entry_type === 'DR' && $e->account?->account_code === '4.2.1');
        $whtEntry = $entries->first(fn (LedgerEntry $e): bool => $e->entry_type === 'DR' && $e->account?->account_code === '4.2.2');

        $partyId = $partyEntry?->account_id;
        $partyBalance = 0.0;
        if ($partyId) {
            $dr = (float) LedgerEntry::query()->where('account_id', $partyId)->sum('debit_amount');
            $cr = (float) LedgerEntry::query()->where('account_id', $partyId)->sum('credit_amount');
            $partyBalance = round($dr - $cr, 2);
        }

        return [
            'party' => $partyEntry?->account,
            'bank' => $voucher->bankAccount ?? $bankEntry?->account,
            'gross_amount' => (float) ($partyEntry?->credit_amount ?? $voucher->total_credit),
            'net_cheque' => (float) ($bankEntry?->debit_amount ?? 0.0),
            'srb_amount' => (float) ($srbEntry?->debit_amount ?? 0.0),
            'wht_amount' => (float) ($whtEntry?->debit_amount ?? 0.0),
            'party_remaining_balance' => $partyBalance,
            'amount_in_words' => $this->srbService->numberToWords((float) ($bankEntry?->debit_amount ?? $voucher->total_credit)),
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function baseSettlementQuery(array $filters)
    {
        $query = Voucher::query()
            ->where('voucher_type', 'CV')
            ->with(['bankAccount', 'entries.account'])
            ->orderByDesc('voucher_date')
            ->orderByDesc('id');

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('voucher_no', 'like', $term)
                    ->orWhere('cheque_no', 'like', $term)
                    ->orWhere('narration', 'like', $term)
                    ->orWhereHas('entries.account', fn ($aq) => $aq->where('account_title', 'like', $term));
            });
        }

        if (! empty($filters['party_id'])) {
            $partyId = (int) $filters['party_id'];
            $query->whereHas('entries', fn ($eq) => $eq->where('account_id', $partyId)->where('entry_type', 'CR'));
        }

        if (! empty($filters['bank_account_id'])) {
            $query->where('bank_account_id', (int) $filters['bank_account_id']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('voucher_date', '>=', (string) $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('voucher_date', '<=', (string) $filters['date_to']);
        }

        return $query;
    }
}
