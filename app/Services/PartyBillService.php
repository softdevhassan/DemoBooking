<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Bilty;
use App\Models\PartyBill;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

final class PartyBillService
{
    public function __construct(
        private readonly NumberingService $numbering,
        private readonly SrbService $srbService,
        private readonly AccountingService $accounting,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function listBills(array $filters): LengthAwarePaginator
    {
        $query = PartyBill::query()
            ->with(['party', 'creator'])
            ->orderByDesc('bill_date')
            ->orderByDesc('id');

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function ($q) use ($term): void {
                $q->where('bill_no', 'like', $term)
                    ->orWhere('invoice_title', 'like', $term)
                    ->orWhere('notes', 'like', $term)
                    ->orWhereHas('party', fn ($pq) => $pq->where('account_title', 'like', $term));
            });
        }

        if (! empty($filters['party_id'])) {
            $query->where('party_id', (int) $filters['party_id']);
        }

        if (! empty($filters['billing_mode'])) {
            $query->where('billing_mode', (string) $filters['billing_mode']);
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('bill_date', '>=', (string) $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('bill_date', '<=', (string) $filters['date_to']);
        }

        return $query->paginate(100)->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    public function preview(array $params): array
    {
        $partyId = (int) ($params['party_id'] ?? 0);
        $party = Account::query()->findOrFail($partyId);

        $mode = ($params['billing_mode'] ?? 'range') === 'monthly' ? 'monthly' : 'range';
        $periodStart = null;
        $periodEnd = null;

        if ($mode === 'monthly' && ! empty($params['billing_month'])) {
            $dt = Carbon::createFromFormat('Y-m', (string) $params['billing_month']);
            if ($dt) {
                $periodStart = $dt->copy()->startOfMonth()->toDateString();
                $periodEnd = $dt->copy()->endOfMonth()->toDateString();
            }
        } else {
            $periodStart = ! empty($params['period_start']) ? (string) $params['period_start'] : null;
            $periodEnd = ! empty($params['period_end']) ? (string) $params['period_end'] : null;
        }

        $editingBillId = ! empty($params['editing_bill_id']) ? (int) $params['editing_bill_id'] : null;

        $query = Bilty::query()
            ->with(['city', 'sender', 'receiver', 'entries.item', 'entries.packingUnit'])
            ->where('account_id', $partyId)
            ->where('is_cancelled', false)
            ->where(function ($q) use ($editingBillId): void {
                $q->whereNull('party_bill_id');
                if ($editingBillId) {
                    $q->orWhere('party_bill_id', $editingBillId);
                }
            })
            ->orderBy('bilty_date')
            ->orderBy('id');

        if ($periodStart) {
            $query->whereDate('bilty_date', '>=', $periodStart);
        }
        if ($periodEnd) {
            $query->whereDate('bilty_date', '<=', $periodEnd);
        }

        $bilties = $query->get();

        $hdOverrides = is_array($params['home_delivery_data'] ?? null)
            ? $params['home_delivery_data']
            : [];

        $srbPercentage = isset($params['srb_percentage']) && $params['srb_percentage'] !== ''
            ? (float) $params['srb_percentage']
            : ($party->is_srb_party ? (float) $party->srb_percentage : 0.00);

        $rows = [];
        $totalQty = 0.0;
        $totalWeight = 0.0;
        $freightTotal = 0.0;
        $totalHomeDelivery = 0.0;

        foreach ($bilties as $bilty) {
            $qty = (float) $bilty->entries->sum('qty');
            $weight = (float) $bilty->entries->sum('weight');
            $freight = (float) $bilty->sub_total;
            $hd = array_key_exists((string) $bilty->id, $hdOverrides)
                ? (float) $hdOverrides[(string) $bilty->id]
                : (float) $bilty->home_delivery;

            $lineTotal = round($freight + $hd, 2);
            $totalQty += $qty;
            $totalWeight += $weight;
            $freightTotal += $freight;
            $totalHomeDelivery += $hd;

            $itemSummary = $bilty->entries
                ->map(fn ($e): string => trim(($e->item?->name ?? 'Item').' x'.rtrim(rtrim(number_format((float) $e->qty, 2, '.', ''), '0'), '.')))
                ->implode(', ');

            $rows[] = [
                'id' => $bilty->id,
                'bilty_no' => $bilty->bilty_no,
                'bilty_date' => $bilty->bilty_date->format('Y-m-d'),
                'city_name' => $bilty->city?->city_name ?? '-',
                'sender_name' => $bilty->sender?->name ?? '-',
                'receiver_name' => $bilty->receiver?->name ?? '-',
                'dc_mark' => $bilty->dc_mark ?? '',
                'items_summary' => $itemSummary,
                'qty' => round($qty, 2),
                'weight' => round($weight, 2),
                'freight' => round($freight, 2),
                'home_delivery' => round($hd, 2),
                'line_total' => $lineTotal,
            ];
        }

        $subTotal = round($freightTotal + $totalHomeDelivery, 2);
        $srbAmount = (float) round($subTotal * ($srbPercentage / 100), 0, PHP_ROUND_HALF_UP);
        $grandTotal = round($subTotal + $srbAmount, 2);

        return [
            'party' => [
                'id' => $party->id,
                'account_code' => $party->account_code,
                'account_title' => $party->account_title,
                'is_srb_party' => $party->is_srb_party,
                'srb_percentage' => (float) $party->srb_percentage,
                'ntn_no' => $party->ntn_no,
                's_tax_no' => $party->s_tax_no,
            ],
            'billing_mode' => $mode,
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
            'bilties' => $rows,
            'summary' => [
                'bilties_count' => count($rows),
                'total_qty' => round($totalQty, 2),
                'total_weight' => round($totalWeight, 2),
                'freight_total' => round($freightTotal, 2),
                'total_home_delivery' => round($totalHomeDelivery, 2),
                'sub_total' => $subTotal,
                'srb_percentage' => round($srbPercentage, 2),
                'srb_amount' => $srbAmount,
                'grand_total' => $grandTotal,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data, int $userId): PartyBill
    {
        return DB::transaction(function () use ($data, $userId): PartyBill {
            $biltyIds = array_values(array_unique(array_map('intval', (array) ($data['bilty_ids'] ?? []))));
            $hdMap = is_array($data['home_delivery_data'] ?? null) ? $data['home_delivery_data'] : [];
            $party = Account::query()->findOrFail((int) $data['party_id']);

            $computed = $this->computeFromSelectedBilties(
                $biltyIds,
                $party,
                $hdMap,
                isset($data['srb_percentage']) && $data['srb_percentage'] !== '' ? (float) $data['srb_percentage'] : null,
            );

            $mode = ($data['billing_mode'] ?? 'range') === 'monthly' ? 'monthly' : 'range';
            [$periodStart, $periodEnd] = $this->resolveDates($mode, $data);

            $bill = PartyBill::query()->create([
                'bill_no' => $this->numbering->nextPartyBillNo(),
                'party_id' => $party->id,
                'bill_date' => (string) $data['bill_date'],
                'billing_mode' => $mode,
                'billing_month' => $mode === 'monthly' ? ($data['billing_month'] ?? null) : null,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'bilties_count' => $computed['bilties_count'],
                'total_qty' => $computed['total_qty'],
                'total_weight' => $computed['total_weight'],
                'sub_total' => $computed['sub_total'],
                'srb_percentage' => $computed['srb_percentage'],
                'srb_amount' => $computed['srb_amount'],
                'grand_total' => $computed['grand_total'],
                'has_home_delivery' => $computed['total_home_delivery'] > 0,
                'total_home_delivery' => $computed['total_home_delivery'],
                'home_delivery_data' => $computed['home_delivery_data'],
                'invoice_title' => $data['invoice_title'] ?? null,
                'bilty_ids' => $computed['bilty_ids'],
                'notes' => $data['notes'] ?? null,
                'created_by' => $userId,
            ]);

            $this->postAccountingVoucher($bill, $userId);

            if (! empty($computed['bilty_ids'])) {
                Bilty::query()
                    ->whereIn('id', $computed['bilty_ids'])
                    ->update(['party_bill_id' => $bill->id]);
            }

            return $bill->fresh(['party', 'bilties']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(PartyBill $bill, array $data, int $userId): PartyBill
    {
        return DB::transaction(function () use ($bill, $data, $userId): PartyBill {
            if ($bill->voucher) {
                $this->accounting->deleteVoucher($bill->voucher);
                $bill->update(['voucher_id' => null]);
            }
            Bilty::query()
                ->where('party_bill_id', $bill->id)
                ->update(['party_bill_id' => null]);

            $biltyIds = array_values(array_unique(array_map('intval', (array) ($data['bilty_ids'] ?? []))));
            $hdMap = is_array($data['home_delivery_data'] ?? null) ? $data['home_delivery_data'] : [];
            $party = Account::query()->findOrFail((int) ($data['party_id'] ?? $bill->party_id));

            $computed = $this->computeFromSelectedBilties(
                $biltyIds,
                $party,
                $hdMap,
                isset($data['srb_percentage']) && $data['srb_percentage'] !== '' ? (float) $data['srb_percentage'] : null,
            );

            $mode = ($data['billing_mode'] ?? $bill->billing_mode) === 'monthly' ? 'monthly' : 'range';
            [$periodStart, $periodEnd] = $this->resolveDates($mode, $data);

            $bill->update([
                'party_id' => $party->id,
                'bill_date' => (string) ($data['bill_date'] ?? $bill->bill_date->toDateString()),
                'billing_mode' => $mode,
                'billing_month' => $mode === 'monthly' ? ($data['billing_month'] ?? $bill->billing_month) : null,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'bilties_count' => $computed['bilties_count'],
                'total_qty' => $computed['total_qty'],
                'total_weight' => $computed['total_weight'],
                'sub_total' => $computed['sub_total'],
                'srb_percentage' => $computed['srb_percentage'],
                'srb_amount' => $computed['srb_amount'],
                'grand_total' => $computed['grand_total'],
                'has_home_delivery' => $computed['total_home_delivery'] > 0,
                'total_home_delivery' => $computed['total_home_delivery'],
                'home_delivery_data' => $computed['home_delivery_data'],
                'invoice_title' => $data['invoice_title'] ?? null,
                'bilty_ids' => $computed['bilty_ids'],
                'notes' => $data['notes'] ?? null,
            ]);
            $this->postAccountingVoucher($bill->fresh(), $userId);

            if (! empty($computed['bilty_ids'])) {
                Bilty::query()
                    ->whereIn('id', $computed['bilty_ids'])
                    ->update(['party_bill_id' => $bill->id]);
            }

            return $bill->fresh(['party', 'bilties']);
        });
    }

    public function delete(PartyBill $bill): void
    {
        DB::transaction(function () use ($bill): void {
            if ($bill->voucher) {
                $this->accounting->deleteVoucher($bill->voucher);
            }
            Bilty::query()
                ->where('party_bill_id', $bill->id)
                ->update(['party_bill_id' => null]);

            $bill->delete();
        });
    }

    public function numberToWords(float $amount): string
    {
        return $this->srbService->numberToWords($amount);
    }

    private function postAccountingVoucher(PartyBill $bill, int $userId): void
    {
        $revenueAccount = Account::query()->where('account_code', '5.1.1')->firstOrFail();
        $lines = [
            ['account_id' => $bill->party_id, 'debit_amount' => (float) $bill->grand_total, 'credit_amount' => 0, 'description' => 'Party bill '.$bill->bill_no],
            ['account_id' => $revenueAccount->id, 'debit_amount' => 0, 'credit_amount' => (float) $bill->sub_total, 'description' => 'Freight revenue '.$bill->bill_no],
        ];
        if ((float) $bill->srb_amount > 0) {
            $taxAccount = Account::query()->where('account_code', '4.2.1')->firstOrFail();
            $lines[] = ['account_id' => $taxAccount->id, 'debit_amount' => 0, 'credit_amount' => (float) $bill->srb_amount, 'description' => 'SRB payable '.$bill->bill_no];
        }
        $voucher = $this->accounting->createVoucher([
            'voucher_type' => 'JV',
            'voucher_date' => $bill->bill_date->toDateString(),
            'narration' => 'Party bill '.$bill->bill_no,
            'lines' => $lines,
        ], $userId);
        $bill->update(['voucher_id' => $voucher->id]);
    }

    /**
     * @param  array<int, int>  $biltyIds
     * @param  array<string|int, mixed>  $hdMap
     * @return array<string, mixed>
     */
    private function computeFromSelectedBilties(array $biltyIds, Account $party, array $hdMap, ?float $srbOverride): array
    {
        $bilties = Bilty::query()
            ->with('entries')
            ->where('account_id', $party->id)
            ->where('is_cancelled', false)
            ->whereIn('id', $biltyIds)
            ->get();

        $totalQty = 0.0;
        $totalWeight = 0.0;
        $freightTotal = 0.0;
        $totalHomeDelivery = 0.0;
        $normalizedHd = [];
        $validIds = [];

        foreach ($bilties as $bilty) {
            $validIds[] = $bilty->id;
            $totalQty += (float) $bilty->entries->sum('qty');
            $totalWeight += (float) $bilty->entries->sum('weight');
            $freightTotal += (float) $bilty->sub_total;

            $hd = array_key_exists((string) $bilty->id, $hdMap)
                ? round((float) $hdMap[(string) $bilty->id], 2)
                : round((float) $bilty->home_delivery, 2);

            $normalizedHd[(string) $bilty->id] = $hd;
            $totalHomeDelivery += $hd;
        }

        $subTotal = round($freightTotal + $totalHomeDelivery, 2);
        $srbPercentage = $srbOverride ?? ($party->is_srb_party ? (float) $party->srb_percentage : 0.00);
        $srbAmount = (float) round($subTotal * ($srbPercentage / 100), 0, PHP_ROUND_HALF_UP);
        $grandTotal = round($subTotal + $srbAmount, 2);

        return [
            'bilty_ids' => $validIds,
            'bilties_count' => count($validIds),
            'total_qty' => round($totalQty, 2),
            'total_weight' => round($totalWeight, 2),
            'total_home_delivery' => round($totalHomeDelivery, 2),
            'home_delivery_data' => $normalizedHd,
            'sub_total' => $subTotal,
            'srb_percentage' => round($srbPercentage, 2),
            'srb_amount' => $srbAmount,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: string|null, 1: string|null}
     */
    private function resolveDates(string $mode, array $data): array
    {
        if ($mode === 'monthly' && ! empty($data['billing_month'])) {
            $dt = Carbon::createFromFormat('Y-m', (string) $data['billing_month']);
            if ($dt) {
                return [$dt->copy()->startOfMonth()->toDateString(), $dt->copy()->endOfMonth()->toDateString()];
            }
        }

        return [
            ! empty($data['period_start']) ? (string) $data['period_start'] : null,
            ! empty($data['period_end']) ? (string) $data['period_end'] : null,
        ];
    }
}
