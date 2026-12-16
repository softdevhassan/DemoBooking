<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Bilty;
use App\Models\Challan;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class ChallanService
{
    public function __construct(
        private readonly NumberingService $numbering,
    ) {}

    /**
     * Paginated list of challans with filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 100): LengthAwarePaginator
    {
        $query = Challan::query()
            ->with(['vehicle', 'dispatch'])
            ->withCount('bilties')
            ->orderByDesc('challan_no');

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(static function ($q) use ($search): void {
                $q->where('challan_no', 'like', "%{$search}%")
                    ->orWhere('loading_clerk', 'like', "%{$search}%")
                    ->orWhere('special_notes', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', static function ($vq) use ($search): void {
                        $vq->where('vehicle_number', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        if (! empty($filters['vehicle_id'])) {
            $query->where('vehicle_id', (int) $filters['vehicle_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('challan_date', '>=', (string) $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('challan_date', '<=', (string) $filters['to_date']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Paginated list of COMPLETED challans not yet attached to any dispatch.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginateReversible(array $filters = [], int $perPage = 100): LengthAwarePaginator
    {
        $query = Challan::query()
            ->with(['vehicle'])
            ->withCount('bilties')
            ->where('status', 'COMPLETED')
            ->whereNull('dispatch_id')
            ->orderByDesc('challan_no');

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(static function ($q) use ($search): void {
                $q->where('challan_no', 'like', "%{$search}%")
                    ->orWhere('loading_clerk', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', static function ($vq) use ($search): void {
                        $vq->where('vehicle_number', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['vehicle_id'])) {
            $query->where('vehicle_id', (int) $filters['vehicle_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('challan_date', '>=', (string) $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('challan_date', '<=', (string) $filters['to_date']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Find unlinked, non-cancelled bilties filtered by date and cities.
     *
     * @param  array<string, mixed>  $filters
     * @return Collection<int, Bilty>
     */
    public function availableBilties(array $filters = []): Collection
    {
        $query = Bilty::query()
            ->with(['city', 'forwardedCity', 'sender', 'receiver', 'entries.item', 'entries.packingUnit'])
            ->whereNull('challan_id')
            ->where('is_cancelled', false)
            ->orderByDesc('bilty_date')
            ->orderByDesc('id');

        if (! empty($filters['from_date'])) {
            $query->whereDate('bilty_date', '>=', (string) $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('bilty_date', '<=', (string) $filters['to_date']);
        }

        $cityIds = array_values(array_filter(array_map('intval', (array) ($filters['city_ids'] ?? []))));
        if ($cityIds !== []) {
            $query->where(static function ($q) use ($cityIds): void {
                $q->whereIn('city_id', $cityIds)
                    ->orWhereIn('forwarded_city_id', $cityIds);
            });
        }

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(static function ($q) use ($search): void {
                $q->where('bilty_no', 'like', "%{$search}%")
                    ->orWhereHas('sender', static fn ($sq) => $sq->where('sender_name', 'like', "%{$search}%"))
                    ->orWhereHas('receiver', static fn ($rq) => $rq->where('receiver_name', 'like', "%{$search}%"));
            });
        }

        return $query->limit(500)->get();
    }

    /**
     * Create a new INCOMPLETE challan and link selected bilties.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $userId): Challan
    {
        return DB::transaction(function () use ($data, $userId): Challan {
            $cityIds = array_values(array_unique(array_filter(array_map('intval', (array) ($data['city_ids'] ?? [])))));
            $biltyIds = array_values(array_unique(array_filter(array_map('intval', (array) ($data['bilty_ids'] ?? [])))));

            $challan = Challan::query()->create([
                'challan_no' => $this->numbering->nextChallanNo(),
                'vehicle_id' => (int) $data['vehicle_id'],
                'loading_clerk' => $data['loading_clerk'] ?? null,
                'challan_date' => $data['challan_date'],
                'delivery_amount' => 0.0,
                'station_delivery_rates' => null,
                'challan_amount' => 0.0,
                'dispatch_id' => null,
                'city_ids' => $cityIds,
                'special_notes' => $data['special_notes'] ?? null,
                'status' => 'INCOMPLETE',
                'updated_by' => $userId,
            ]);

            if ($biltyIds !== []) {
                Bilty::query()
                    ->whereNull('challan_id')
                    ->where('is_cancelled', false)
                    ->whereIn('id', $biltyIds)
                    ->update(['challan_id' => $challan->id]);
            }

            $this->recalculateTotals($challan);

            return $challan->fresh(['vehicle', 'bilties']);
        });
    }

    /**
     * Update challan details, delivery rates, status, and recalculate totals.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Challan $challan, array $data, int $userId): Challan
    {
        return DB::transaction(function () use ($challan, $data, $userId): Challan {
            $newStatus = (string) ($data['status'] ?? $challan->status);

            if ($challan->dispatch_id !== null && $newStatus !== 'COMPLETED') {
                throw new InvalidArgumentException('Cannot change status of a challan already attached to a dispatch.');
            }

            if (! in_array($newStatus, ['INCOMPLETE', 'COMPLETED'], true)) {
                $newStatus = $challan->status;
            }

            $cityIds = array_key_exists('city_ids', $data)
                ? array_values(array_unique(array_filter(array_map('intval', (array) $data['city_ids']))))
                : ($challan->city_ids ?? []);

            $stationRates = $this->sanitizeStationRates($data['station_delivery_rates'] ?? $challan->station_delivery_rates);
            $deliveryAmount = max(0.0, (float) ($data['delivery_amount'] ?? $challan->delivery_amount));

            $toPayBalance = $this->computeToPayBalance($challan);
            $challanAmount = max(0.0, round($toPayBalance - $deliveryAmount, 2));

            $challan->update([
                'vehicle_id' => (int) ($data['vehicle_id'] ?? $challan->vehicle_id),
                'loading_clerk' => $data['loading_clerk'] ?? $challan->loading_clerk,
                'challan_date' => $data['challan_date'] ?? $challan->challan_date,
                'city_ids' => $cityIds,
                'special_notes' => $data['special_notes'] ?? $challan->special_notes,
                'delivery_amount' => round($deliveryAmount, 2),
                'station_delivery_rates' => $stationRates,
                'challan_amount' => $challanAmount,
                'status' => $newStatus,
                'updated_by' => $userId,
            ]);

            return $challan->fresh(['vehicle', 'bilties']);
        });
    }

    /**
     * Attach unlinked bilties to an existing challan and recalculate totals.
     *
     * @param  array<int, int>  $biltyIds
     */
    public function attachBilties(Challan $challan, array $biltyIds, int $userId): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $biltyIds))));
        if ($ids === []) {
            return 0;
        }

        return DB::transaction(function () use ($challan, $ids, $userId): int {
            $count = Bilty::query()
                ->whereNull('challan_id')
                ->where('is_cancelled', false)
                ->whereIn('id', $ids)
                ->update(['challan_id' => $challan->id]);

            $challan->updated_by = $userId;
            $this->recalculateTotals($challan);

            return $count;
        });
    }

    /**
     * Detach a single bilty from a challan and recalculate totals.
     */
    public function detachBilty(Challan $challan, Bilty $bilty, int $userId): void
    {
        if ((int) $bilty->challan_id !== (int) $challan->id) {
            throw new InvalidArgumentException('Bilty does not belong to this challan.');
        }

        if ($challan->dispatch_id !== null) {
            throw new InvalidArgumentException('Cannot detach bilties from a challan that is already dispatched.');
        }

        DB::transaction(function () use ($challan, $bilty, $userId): void {
            $bilty->update(['challan_id' => null]);
            $challan->updated_by = $userId;
            $this->recalculateTotals($challan);
        });
    }

    /**
     * Detach all bilties and delete the challan.
     */
    public function delete(Challan $challan, bool $isSuperUser = false): void
    {
        if ($challan->dispatch_id !== null && ! $isSuperUser) {
            throw new InvalidArgumentException('Cannot delete a challan attached to a truck dispatch.');
        }

        if ($challan->status !== 'INCOMPLETE' && ! $isSuperUser) {
            throw new InvalidArgumentException('Only INCOMPLETE challans can be deleted.');
        }

        DB::transaction(static function () use ($challan): void {
            Bilty::query()
                ->where('challan_id', $challan->id)
                ->update(['challan_id' => null]);

            $challan->delete();
        });
    }

    /**
     * Revert a COMPLETED challan (not yet dispatched) back to INCOMPLETE.
     */
    public function reverse(Challan $challan, int $userId): Challan
    {
        if ($challan->dispatch_id !== null) {
            throw new InvalidArgumentException('Cannot reverse a challan that is already attached to a dispatch.');
        }

        if ($challan->status !== 'COMPLETED') {
            throw new InvalidArgumentException('Only COMPLETED challans can be reversed.');
        }

        $challan->update([
            'status' => 'INCOMPLETE',
            'updated_by' => $userId,
        ]);

        return $challan->fresh();
    }

    /**
     * Compute financial breakdown separating PAID (zeroed) and TO_PAY bilties.
     *
     * @return array<string, mixed>
     */
    public function buildBreakdown(Challan $challan): array
    {
        $challan->loadMissing([
            'vehicle',
            'bilties.city',
            'bilties.forwardedCity',
            'bilties.sender',
            'bilties.receiver',
            'bilties.entries.item',
            'bilties.entries.packingUnit',
        ]);

        $paidBilties = $challan->bilties->where('bilty_status', 'PAID')->values();
        $toPayBilties = $challan->bilties->where('bilty_status', 'TO_PAY')->values();

        $toPaySubTotal = (float) $toPayBilties->sum('sub_total');
        $toPayDiscount = (float) $toPayBilties->sum('discount');
        $toPayPaid = (float) $toPayBilties->sum('paid');
        $toPayBalance = (float) $toPayBilties->sum(static fn (Bilty $b): float => max(0.0, (float) $b->due));

        $totalQty = 0.0;
        $totalWeight = 0.0;
        foreach ($challan->bilties as $bilty) {
            foreach ($bilty->entries as $entry) {
                $totalQty += (float) $entry->qty;
                $totalWeight += (float) $entry->weight;
            }
        }

        return [
            'paid_bilties' => $paidBilties,
            'to_pay_bilties' => $toPayBilties,
            'paid_count' => $paidBilties->count(),
            'to_pay_count' => $toPayBilties->count(),
            'to_pay_sub_total' => round($toPaySubTotal, 2),
            'to_pay_discount' => round($toPayDiscount, 2),
            'to_pay_paid' => round($toPayPaid, 2),
            'to_pay_balance' => round($toPayBalance, 2),
            'delivery_amount' => round((float) $challan->delivery_amount, 2),
            'challan_amount' => round(max(0.0, $toPayBalance - (float) $challan->delivery_amount), 2),
            'total_qty' => round($totalQty, 2),
            'total_weight' => round($totalWeight, 2),
        ];
    }

    private function computeToPayBalance(Challan $challan): float
    {
        $bilties = Bilty::query()
            ->where('challan_id', $challan->id)
            ->where('bilty_status', 'TO_PAY')
            ->get(['sub_total', 'discount', 'paid', 'due']);

        return (float) $bilties->sum(static fn (Bilty $b): float => max(0.0, (float) $b->due));
    }

    private function recalculateTotals(Challan $challan): void
    {
        $toPayBalance = $this->computeToPayBalance($challan);
        $challan->challan_amount = max(0.0, round($toPayBalance - (float) $challan->delivery_amount, 2));
        $challan->save();
    }

    /**
     * @param  mixed  $rates
     * @return array<string, float>|null
     */
    private function sanitizeStationRates(mixed $rates): ?array
    {
        if (! is_array($rates)) {
            return null;
        }

        $clean = [];
        foreach ($rates as $key => $value) {
            $k = trim((string) $key);
            if ($k === '') {
                continue;
            }
            $clean[$k] = max(0.0, round((float) $value, 2));
        }

        return $clean === [] ? null : $clean;
    }
}
