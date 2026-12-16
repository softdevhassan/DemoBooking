<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Branch;
use App\Models\Bilty;
use App\Models\City;
use App\Models\Item;
use App\Models\PackingUnit;
use App\Models\Receiver;
use App\Models\Sender;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

final class BiltyService
{
    public function __construct(
        private readonly NumberingService $numberingService,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     */
    public function list(array $filters, bool $paginate = true): LengthAwarePaginator|Collection
    {
        $query = Bilty::query()
            ->with(['city', 'forwardedCity', 'sender', 'receiver', 'account', 'challan', 'partyBill'])
            ->withCount('entries');

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('bilty_no', 'like', "%{$search}%")
                    ->orWhere('dc_mark', 'like', "%{$search}%")
                    ->orWhere('bilty_remarks', 'like', "%{$search}%")
                    ->orWhereHas('sender', fn (Builder $sq) => $sq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('receiver', fn (Builder $rq) => $rq->where('name', 'like', "%{$search}%"));
            });
        }

        $status = (string) ($filters['bilty_status'] ?? '');
        if ($status === 'PAID') {
            $query->where('bilty_status', 'PAID')->where('not_pay', false);
        } elseif ($status === 'TO_PAY') {
            $query->where('bilty_status', 'TO_PAY');
        }

        $type = (string) ($filters['bilty_type'] ?? '');
        if (in_array($type, ['AUTOMATIC', 'MANUAL'], true)) {
            $query->where('bilty_type', $type);
        }

        if (! empty($filters['city_id'])) {
            $query->where('city_id', (int) $filters['city_id']);
        }

        if (! empty($filters['account_id'])) {
            $query->where('account_id', (int) $filters['account_id']);
        }

        if (! empty($filters['from_date'])) {
            $query->whereDate('bilty_date', '>=', (string) $filters['from_date']);
        }

        if (! empty($filters['to_date'])) {
            $query->whereDate('bilty_date', '<=', (string) $filters['to_date']);
        }

        $query->orderByDesc('id');

        return $paginate
            ? $query->paginate(100)->withQueryString()
            : $query->limit(500)->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilterOptions(): array
    {
        return [
            'cities' => City::query()
                ->orderByRaw("CASE WHEN city_name = 'Karachi' THEN 0 WHEN city_name = 'Lahore' THEN 1 ELSE 2 END, city_name ASC")
                ->get(['id', 'city_name']),
            'accounts' => Account::query()
                ->where('is_header', false)
                ->where('status', 'ACTIVE')
                ->orderBy('account_code')
                ->get(['id', 'account_code', 'account_title']),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getFormContext(): array
    {
        $defaultToPayAccountId = Account::query()
            ->where('account_code', '1.1.3.18')
            ->value('id');

        return [
            'cities' => City::query()
                ->orderByRaw("CASE WHEN city_name = 'Karachi' THEN 0 WHEN city_name = 'Lahore' THEN 1 ELSE 2 END, city_name ASC")
                ->get(['id', 'city_name', 'warehouse', 'phone']),
            'senders' => Sender::query()->orderBy('name')->get(['id', 'name', 'phone']),
            'receivers' => Receiver::query()->orderBy('name')->get(['id', 'name', 'phone']),
            'accounts' => Account::query()
                ->where('is_header', false)
                ->where('status', 'ACTIVE')
                ->orderBy('account_code')
                ->get(['id', 'account_code', 'account_title']),
            'branches' => Branch::query()->orderBy('id')->get(['id', 'name']),
            'items' => Item::query()->orderBy('name')->get(['id', 'name']),
            'packingUnits' => PackingUnit::query()->orderBy('name')->get(['id', 'name']),
            'defaultToPayAccountId' => $defaultToPayAccountId ? (int) $defaultToPayAccountId : null,
            'nextAutoNo' => $this->numberingService->nextBiltyNo(),
            'lastManualNo' => Bilty::query()
                ->where('bilty_type', 'MANUAL')
                ->orderByDesc('id')
                ->value('bilty_no'),
            'fixedDate' => session('fixed_bilty_date'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, int $userId): Bilty
    {
        return DB::transaction(function () use ($data, $userId): Bilty {
            $biltyType = strtoupper((string) ($data['bilty_type'] ?? 'AUTOMATIC'));
            if (! in_array($biltyType, ['AUTOMATIC', 'MANUAL'], true)) {
                $biltyType = 'AUTOMATIC';
            }

            if ($biltyType === 'AUTOMATIC') {
                $biltyNo = $this->numberingService->nextBiltyNo();
            } else {
                $biltyNo = trim((string) ($data['bilty_no'] ?? ''));
                if ($biltyNo === '') {
                    throw ValidationException::withMessages([
                        'bilty_no' => 'Manual bilty number is required.',
                    ]);
                }
                if (Bilty::query()->where('bilty_no', $biltyNo)->exists()) {
                    throw ValidationException::withMessages([
                        'bilty_no' => "Bilty number {$biltyNo} already exists.",
                    ]);
                }
            }

            $this->syncSessionFixedDate($biltyType, $data);

            [$senderId, $receiverId] = $this->resolveSenderAndReceiver($data, $userId);
            [$cityId, $forwardedCityId] = $this->resolveCities($data, $userId);
            $settlement = $this->resolveSettlement($data);
            $entries = $this->normalizeEntries($data['entries'] ?? [], $userId);
            $charges = $this->normalizeCharges($data);
            $subTotal = $this->calculateSubTotal($entries, $charges);

            $bilty = Bilty::query()->create([
                'bilty_no' => $biltyNo,
                'public_token' => Str::random(32),
                'bilty_status' => $settlement['bilty_status'],
                'bilty_type' => $biltyType,
                'city_id' => $cityId,
                'forwarded_city_id' => $forwardedCityId,
                'sender_id' => $senderId,
                'receiver_id' => $receiverId,
                'account_id' => (int) $data['account_id'],
                'branch_id' => (int) ($data['branch_id'] ?? 1),
                'bilty_date' => Carbon::parse((string) $data['bilty_date']),
                'lifter' => $charges['lifter'],
                'mazdori' => $charges['mazdori'],
                'bilty' => $charges['bilty'],
                'other_exp' => $charges['other_exp'],
                'home_delivery' => $charges['home_delivery'],
                'dc_mark' => ! empty($data['dc_mark']) ? trim((string) $data['dc_mark']) : null,
                'bilty_remarks' => ! empty($data['bilty_remarks']) ? trim((string) $data['bilty_remarks']) : null,
                'sub_total' => $subTotal,
                'discount' => (float) ($data['discount'] ?? 0),
                'paid' => $settlement['paid'],
                'not_pay' => $settlement['not_pay'],
                'is_cancelled' => false,
                'updated_by' => $userId,
            ]);

            $bilty->entries()->createMany($entries);

            return $bilty->fresh(['entries.item', 'entries.packingUnit', 'city', 'forwardedCity', 'sender', 'receiver', 'account', 'branch']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Bilty $bilty, array $data, int $userId): Bilty
    {
        return DB::transaction(function () use ($bilty, $data, $userId): Bilty {
            $biltyType = strtoupper((string) ($data['bilty_type'] ?? $bilty->bilty_type));
            if (! in_array($biltyType, ['AUTOMATIC', 'MANUAL'], true)) {
                $biltyType = $bilty->bilty_type;
            }

            $biltyNo = $bilty->bilty_no;
            if ($biltyType === 'MANUAL') {
                $candidate = trim((string) ($data['bilty_no'] ?? ''));
                if ($candidate === '') {
                    throw ValidationException::withMessages([
                        'bilty_no' => 'Manual bilty number is required.',
                    ]);
                }
                if (Bilty::query()->where('bilty_no', $candidate)->where('id', '!=', $bilty->id)->exists()) {
                    throw ValidationException::withMessages([
                        'bilty_no' => "Bilty number {$candidate} already exists.",
                    ]);
                }
                $biltyNo = $candidate;
            }

            $this->syncSessionFixedDate($biltyType, $data);

            [$senderId, $receiverId] = $this->resolveSenderAndReceiver($data, $userId);
            [$cityId, $forwardedCityId] = $this->resolveCities($data, $userId);
            $settlement = $this->resolveSettlement($data);
            $entries = $this->normalizeEntries($data['entries'] ?? [], $userId);
            $charges = $this->normalizeCharges($data);
            $subTotal = $this->calculateSubTotal($entries, $charges);

            $bilty->update([
                'bilty_no' => $biltyNo,
                'bilty_status' => $settlement['bilty_status'],
                'bilty_type' => $biltyType,
                'city_id' => $cityId,
                'forwarded_city_id' => $forwardedCityId,
                'sender_id' => $senderId,
                'receiver_id' => $receiverId,
                'account_id' => (int) $data['account_id'],
                'branch_id' => (int) ($data['branch_id'] ?? $bilty->branch_id),
                'bilty_date' => Carbon::parse((string) $data['bilty_date']),
                'lifter' => $charges['lifter'],
                'mazdori' => $charges['mazdori'],
                'bilty' => $charges['bilty'],
                'other_exp' => $charges['other_exp'],
                'home_delivery' => $charges['home_delivery'],
                'dc_mark' => ! empty($data['dc_mark']) ? trim((string) $data['dc_mark']) : null,
                'bilty_remarks' => ! empty($data['bilty_remarks']) ? trim((string) $data['bilty_remarks']) : null,
                'sub_total' => $subTotal,
                'discount' => (float) ($data['discount'] ?? 0),
                'paid' => $settlement['paid'],
                'not_pay' => $settlement['not_pay'],
                'updated_by' => $userId,
            ]);

            $bilty->entries()->delete();
            $bilty->entries()->createMany($entries);

            return $bilty->fresh(['entries.item', 'entries.packingUnit', 'city', 'forwardedCity', 'sender', 'receiver', 'account', 'branch']);
        });
    }

    public function toggleCancel(Bilty $bilty, int $userId): Bilty
    {
        if ($bilty->challan_id !== null) {
            throw new RuntimeException('Cannot cancel or uncancel a bilty that is already assigned to a challan.');
        }

        $bilty->update([
            'is_cancelled' => ! $bilty->is_cancelled,
            'updated_by' => $userId,
        ]);

        return $bilty;
    }

    public function delete(Bilty $bilty, bool $isSuper): void
    {
        if ($bilty->challan_id !== null && ! $isSuper) {
            throw new RuntimeException('Cannot delete a bilty that is assigned to a challan.');
        }

        if ($bilty->party_bill_id !== null && ! $isSuper) {
            throw new RuntimeException('Cannot delete a bilty that is already billed.');
        }

        $bilty->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncSessionFixedDate(string $biltyType, array $data): void
    {
        if ($biltyType === 'MANUAL' && ! empty($data['fix_date']) && ! empty($data['bilty_date'])) {
            session(['fixed_bilty_date' => Carbon::parse((string) $data['bilty_date'])->format('Y-m-d\TH:i')]);
        } elseif ($biltyType === 'MANUAL' && array_key_exists('fix_date', $data) && empty($data['fix_date'])) {
            session()->forget('fixed_bilty_date');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: int, 1: int}
     */
    private function resolveSenderAndReceiver(array $data, int $userId): array
    {
        $customSender = trim((string) ($data['custom_sender_name'] ?? ''));
        if ($customSender !== '') {
            $sender = Sender::query()->firstOrCreate(
                ['name' => $customSender],
                [
                    'phone' => ! empty($data['custom_sender_phone']) ? trim((string) $data['custom_sender_phone']) : null,
                    'updated_by' => $userId,
                ]
            );
            $senderId = $sender->id;
        } else {
            $senderId = (int) ($data['sender_id'] ?? 0);
        }

        $customReceiver = trim((string) ($data['custom_receiver_name'] ?? ''));
        if ($customReceiver !== '') {
            $receiver = Receiver::query()->firstOrCreate(
                ['name' => $customReceiver],
                [
                    'phone' => ! empty($data['custom_receiver_phone']) ? trim((string) $data['custom_receiver_phone']) : null,
                    'updated_by' => $userId,
                ]
            );
            $receiverId = $receiver->id;
        } else {
            $receiverId = (int) ($data['receiver_id'] ?? 0);
        }

        if ($senderId <= 0) {
            throw ValidationException::withMessages(['sender_id' => 'Please select a sender or enter a custom sender name.']);
        }
        if ($receiverId <= 0) {
            throw ValidationException::withMessages(['receiver_id' => 'Please select a receiver or enter a custom receiver name.']);
        }

        return [$senderId, $receiverId];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: int, 1: int|null}
     */
    private function resolveCities(array $data, int $userId): array
    {
        $customCity = trim((string) ($data['custom_city_name'] ?? ''));
        if ($customCity !== '') {
            $city = City::query()->firstOrCreate(
                ['city_name' => $customCity],
                ['updated_by' => $userId]
            );
            $cityId = $city->id;
        } else {
            $cityId = (int) ($data['city_id'] ?? 0);
        }

        if ($cityId <= 0) {
            throw ValidationException::withMessages([
                'city_id' => 'Please select a destination city or enter a custom city name.',
            ]);
        }

        $customForwardedCity = trim((string) ($data['custom_forwarded_city_name'] ?? ''));
        if ($customForwardedCity !== '') {
            $forwardedCity = City::query()->firstOrCreate(
                ['city_name' => $customForwardedCity],
                ['updated_by' => $userId]
            );
            $forwardedCityId = $forwardedCity->id;
        } else {
            $forwardedCityId = ! empty($data['forwarded_city_id']) ? (int) $data['forwarded_city_id'] : null;
        }

        return [$cityId, $forwardedCityId];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{bilty_status: string, not_pay: bool, paid: float}
     */
    private function resolveSettlement(array $data): array
    {
        $mode = strtoupper((string) ($data['settlement_mode'] ?? 'TO_PAY'));

        return match ($mode) {
            'PAID' => [
                'bilty_status' => 'PAID',
                'not_pay' => false,
                'paid' => max(0.0, (float) ($data['paid'] ?? 0)),
            ],
            default => [
                'bilty_status' => 'TO_PAY',
                'not_pay' => false,
                'paid' => max(0.0, (float) ($data['paid'] ?? 0)),
            ],
        };
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawEntries
     * @return array<int, array<string, mixed>>
     */
    private function normalizeEntries(array $rawEntries, int $userId): array
    {
        $entries = [];
        foreach ($rawEntries as $row) {
            $itemId = (int) ($row['item_id'] ?? 0);

            $packingUnitId = (int) ($row['packing_unit_id'] ?? 0);
            if ($itemId <= 0 || $packingUnitId <= 0) {
                continue;
            }

            $entries[] = [
                'item_id' => $itemId,
                'packing_unit_id' => $packingUnitId,
                'qty' => max(0.0, (float) ($row['qty'] ?? 0)),
                'qty_rate' => max(0.0, (float) ($row['qty_rate'] ?? 0)),
                'weight' => max(0.0, (float) ($row['weight'] ?? 0)),
                'weight_rate' => max(0.0, (float) ($row['weight_rate'] ?? 0)),
                'details' => ! empty($row['details']) ? trim((string) $row['details']) : null,
            ];
        }

        if ($entries === []) {
            throw ValidationException::withMessages([
                'entries' => 'At least one valid item row is required.',
            ]);
        }

        return $entries;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{lifter: float, mazdori: float, bilty: float, other_exp: float, home_delivery: float}
     */
    private function normalizeCharges(array $data): array
    {
        return [
            'lifter' => max(0.0, (float) ($data['lifter'] ?? 0)),
            'mazdori' => max(0.0, (float) ($data['mazdori'] ?? 0)),
            'bilty' => max(0.0, (float) ($data['bilty'] ?? 0)),
            'other_exp' => max(0.0, (float) ($data['other_exp'] ?? 0)),
            'home_delivery' => max(0.0, (float) ($data['home_delivery'] ?? 0)),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $entries
     * @param  array{lifter: float, mazdori: float, bilty: float, other_exp: float, home_delivery: float}  $charges
     */
    private function calculateSubTotal(array $entries, array $charges): float
    {
        $itemsTotal = 0.0;
        foreach ($entries as $entry) {
            $itemsTotal += ($entry['qty'] * $entry['qty_rate']) + ($entry['weight'] * $entry['weight_rate']);
        }

        return round(
            $itemsTotal
            + $charges['lifter']
            + $charges['mazdori']
            + $charges['bilty']
            + $charges['other_exp']
            + $charges['home_delivery'],
            2
        );
    }
}
