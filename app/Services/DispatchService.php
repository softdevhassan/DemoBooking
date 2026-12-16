<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Challan;
use App\Models\TruckDispatch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class DispatchService
{
    /**
     * Paginated list of truck dispatches with filters.
     *
     * @param  array<string, mixed>  $filters
     */
    public function paginate(array $filters = [], int $perPage = 100): LengthAwarePaginator
    {
        $query = TruckDispatch::query()
            ->with(['vehicle', 'challans'])
            ->withCount('challans')
            ->orderByDesc('dispatch_date')
            ->orderByDesc('id');

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(static function ($q) use ($search): void {
                $q->where('id', 'like', "%{$search}%")
                    ->orWhere('remarks', 'like', "%{$search}%")
                    ->orWhereHas('vehicle', static function ($vq) use ($search): void {
                        $vq->where('vehicle_number', 'like', "%{$search}%")
                            ->orWhere('driver_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('challans', static function ($cq) use ($search): void {
                        $cq->where('challan_no', 'like', "%{$search}%");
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
            $query->whereDate('dispatch_date', '>=', (string) $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('dispatch_date', '<=', (string) $filters['to_date']);
        }

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Completed challans not yet assigned to any dispatch, grouped by vehicle.
     *
     * @return SupportCollection<int, array<string, mixed>>
     */
    public function pendingCompletedByVehicle(): SupportCollection
    {
        $challans = Challan::query()
            ->with(['vehicle', 'bilties'])
            ->where('status', 'COMPLETED')
            ->whereNull('dispatch_id')
            ->orderByDesc('challan_date')
            ->get();

        return $challans->groupBy('vehicle_id')->map(static function (Collection $group, int|string $vehicleId): array {
            $first = $group->first();

            return [
                'vehicle_id' => (int) $vehicleId,
                'vehicle' => $first?->vehicle,
                'challans' => $group->values(),
                'challans_count' => $group->count(),
                'total_delivery' => round((float) $group->sum('delivery_amount'), 2),
                'total_challan_amount' => round((float) $group->sum('challan_amount'), 2),
            ];
        })->values();
    }

    /**
     * Available COMPLETED challans not yet attached to any dispatch.
     *
     * @return Collection<int, Challan>
     */
    public function availableCompletedChallans(?int $vehicleId = null): Collection
    {
        $query = Challan::query()
            ->with(['vehicle'])
            ->withCount('bilties')
            ->where('status', 'COMPLETED')
            ->whereNull('dispatch_id')
            ->orderByDesc('challan_no');

        if ($vehicleId !== null) {
            $query->where('vehicle_id', $vehicleId);
        }

        return $query->get();
    }

    /**
     * Create a new truck dispatch and optionally attach completed challans.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $userId): TruckDispatch
    {
        return DB::transaction(function () use ($data, $userId): TruckDispatch {
            $vehicleId = (int) $data['vehicle_id'];
            $challanIds = array_values(array_unique(array_filter(array_map('intval', (array) ($data['challan_ids'] ?? [])))));

            $dispatch = TruckDispatch::query()->create([
                'dispatch_date' => $data['dispatch_date'] ?? now(),
                'vehicle_id' => $vehicleId,
                'remarks' => $data['remarks'] ?? null,
                'status' => 'DRAFT',
                'json_values' => ['collective' => $this->defaultCollective()],
                'updated_by' => $userId,
            ]);

            if ($challanIds !== []) {
                Challan::query()
                    ->where('status', 'COMPLETED')
                    ->whereNull('dispatch_id')
                    ->whereIn('id', $challanIds)
                    ->update(['dispatch_id' => $dispatch->id]);
            }

            $this->syncCollectiveTotals($dispatch);

            return $dispatch->fresh(['vehicle', 'challans']);
        });
    }

    /**
     * Update dispatch details, attached challan amounts, 2-panel collective sheet, and status.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(TruckDispatch $dispatch, array $data, int $userId): TruckDispatch
    {
        return DB::transaction(function () use ($dispatch, $data, $userId): TruckDispatch {
            $status = (string) ($data['status'] ?? $dispatch->status);
            if (! in_array($status, ['DRAFT', 'PENDING', 'DISPATCHED'], true)) {
                $status = $dispatch->status;
            }

            if (! empty($data['challans']) && is_array($data['challans'])) {
                foreach ($data['challans'] as $challanId => $row) {
                    $challan = Challan::query()
                        ->where('dispatch_id', $dispatch->id)
                        ->find((int) $challanId);

                    if (! $challan || ! is_array($row)) {
                        continue;
                    }

                    $delivery = max(0.0, round((float) ($row['delivery_amount'] ?? $challan->delivery_amount), 2));
                    $amount = max(0.0, round((float) ($row['challan_amount'] ?? $challan->challan_amount), 2));

                    $challan->update([
                        'delivery_amount' => $delivery,
                        'challan_amount' => $amount,
                        'updated_by' => $userId,
                    ]);
                }
            }

            $challanSum = round((float) Challan::query()
                ->where('dispatch_id', $dispatch->id)
                ->sum('challan_amount'), 2);

            $collectiveInput = (array) ($data['collective'] ?? []);
            $collective = $this->buildCollective($collectiveInput, $challanSum);

            $jsonValues = (array) ($dispatch->json_values ?? []);
            $jsonValues['collective'] = $collective;

            $dispatch->update([
                'dispatch_date' => $data['dispatch_date'] ?? $dispatch->dispatch_date,
                'vehicle_id' => (int) ($data['vehicle_id'] ?? $dispatch->vehicle_id),
                'remarks' => $data['remarks'] ?? $dispatch->remarks,
                'status' => $status,
                'json_values' => $jsonValues,
                'updated_by' => $userId,
            ]);

            return $dispatch->fresh(['vehicle', 'challans']);
        });
    }

    /**
     * Attach COMPLETED challans to this dispatch.
     *
     * @param  array<int, int>  $challanIds
     */
    public function attachChallans(TruckDispatch $dispatch, array $challanIds, int $userId): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $challanIds))));
        if ($ids === []) {
            return 0;
        }

        return DB::transaction(function () use ($dispatch, $ids, $userId): int {
            $count = Challan::query()
                ->where('status', 'COMPLETED')
                ->whereNull('dispatch_id')
                ->whereIn('id', $ids)
                ->update([
                    'dispatch_id' => $dispatch->id,
                    'updated_by' => $userId,
                ]);

            $dispatch->updated_by = $userId;
            $this->syncCollectiveTotals($dispatch);

            return $count;
        });
    }

    /**
     * Detach a challan from this dispatch.
     */
    public function detachChallan(TruckDispatch $dispatch, Challan $challan, int $userId): void
    {
        if ((int) $challan->dispatch_id !== (int) $dispatch->id) {
            throw new InvalidArgumentException('Challan does not belong to this dispatch.');
        }

        DB::transaction(function () use ($dispatch, $challan, $userId): void {
            $challan->update([
                'dispatch_id' => null,
                'updated_by' => $userId,
            ]);

            $dispatch->updated_by = $userId;
            $this->syncCollectiveTotals($dispatch);
        });
    }

    /**
     * Delete a truck dispatch and detach its challans.
     */
    public function delete(TruckDispatch $dispatch, bool $isSuperUser = false): void
    {
        if ($dispatch->status === 'DISPATCHED' && ! $isSuperUser) {
            throw new InvalidArgumentException('Dispatched records can only be deleted by a super user.');
        }

        DB::transaction(static function () use ($dispatch): void {
            Challan::query()
                ->where('dispatch_id', $dispatch->id)
                ->update(['dispatch_id' => null]);

            $dispatch->delete();
        });
    }

    /**
     * Default 2-panel collective settlement structure.
     *
     * @return array<string, mixed>
     */
    public function defaultCollective(): array
    {
        return [
            'challan_ki_raqam' => 0.0,
            'gariyon_ka_kharcha' => 0.0,
            'sabka_custom_akhrajaat' => 0.0,
            'mojuda_custom_akhrajaat' => 0.0,
            'mojuda_gari_commission' => 0.0,
            'kabil_ada_raqam' => 0.0,
            'selected_city_id' => null,
            'sabka_gari_commission' => 0.0,
            'manshiyana_commission' => 0.0,
            'deegar_katoti' => 0.0,
            'deegar_shehr_peshgi' => 0.0,
            'sabka_kat_akhrajaat' => 0.0,
            'sabka_gari_bohnj' => 0.0,
            'group_diff' => 0.0,
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function buildCollective(array $input, float $challanSum): array
    {
        $challanKiRaqam = array_key_exists('challan_ki_raqam', $input)
            ? round((float) $input['challan_ki_raqam'], 2)
            : $challanSum;

        $gariyonKaKharcha = round((float) ($input['gariyon_ka_kharcha'] ?? 0), 2);
        $sabkaCustom = round((float) ($input['sabka_custom_akhrajaat'] ?? 0), 2);
        $mojudaCustom = round((float) ($input['mojuda_custom_akhrajaat'] ?? 0), 2);
        $mojudaCommission = round((float) ($input['mojuda_gari_commission'] ?? 0), 2);

        $panel1Deductions = $gariyonKaKharcha + $sabkaCustom + $mojudaCustom + $mojudaCommission;
        $kabilAdaRaqam = round($challanKiRaqam - $panel1Deductions, 2);

        $selectedCityId = ! empty($input['selected_city_id']) ? (int) $input['selected_city_id'] : null;
        $sabkaGariCommission = round((float) ($input['sabka_gari_commission'] ?? 0), 2);
        $manshiyanaCommission = round((float) ($input['manshiyana_commission'] ?? 0), 2);
        $deegarKatoti = round((float) ($input['deegar_katoti'] ?? 0), 2);
        $deegarShehrPeshgi = round((float) ($input['deegar_shehr_peshgi'] ?? 0), 2);
        $sabkaKatAkhrajaat = round((float) ($input['sabka_kat_akhrajaat'] ?? 0), 2);
        $sabkaGariBohnj = round((float) ($input['sabka_gari_bohnj'] ?? 0), 2);

        $panel2Total = $sabkaGariCommission
            + $manshiyanaCommission
            + $deegarKatoti
            + $deegarShehrPeshgi
            + $sabkaKatAkhrajaat
            + $sabkaGariBohnj;

        $groupDiff = round($kabilAdaRaqam - $panel2Total, 2);

        return [
            'challan_ki_raqam' => $challanKiRaqam,
            'gariyon_ka_kharcha' => $gariyonKaKharcha,
            'sabka_custom_akhrajaat' => $sabkaCustom,
            'mojuda_custom_akhrajaat' => $mojudaCustom,
            'mojuda_gari_commission' => $mojudaCommission,
            'kabil_ada_raqam' => $kabilAdaRaqam,
            'selected_city_id' => $selectedCityId,
            'sabka_gari_commission' => $sabkaGariCommission,
            'manshiyana_commission' => $manshiyanaCommission,
            'deegar_katoti' => $deegarKatoti,
            'deegar_shehr_peshgi' => $deegarShehrPeshgi,
            'sabka_kat_akhrajaat' => $sabkaKatAkhrajaat,
            'sabka_gari_bohnj' => $sabkaGariBohnj,
            'group_diff' => $groupDiff,
        ];
    }

    private function syncCollectiveTotals(TruckDispatch $dispatch): void
    {
        $challanSum = round((float) Challan::query()
            ->where('dispatch_id', $dispatch->id)
            ->sum('challan_amount'), 2);

        $jsonValues = (array) ($dispatch->json_values ?? []);
        $existing = (array) ($jsonValues['collective'] ?? $this->defaultCollective());
        $existing['challan_ki_raqam'] = $challanSum;

        $jsonValues['collective'] = $this->buildCollective($existing, $challanSum);
        $dispatch->json_values = $jsonValues;
        $dispatch->save();
    }
}
