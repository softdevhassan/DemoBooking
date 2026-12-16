<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\City;
use App\Models\Item;
use App\Models\ItemRate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ItemRateController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $accountId = $request->integer('account_id') ?: null;
        $cityId = $request->integer('city_id') ?: null;
        $itemId = $request->integer('item_id') ?: null;

        $query = ItemRate::query()
            ->with([
                'account:id,account_code,account_title',
                'city:id,city_name',
                'item:id,name',
            ])
            ->when($accountId !== null, fn ($q) => $q->where('account_id', $accountId))
            ->when($cityId !== null, fn ($q) => $q->where('city_id', $cityId))
            ->when($itemId !== null, fn ($q) => $q->where('item_id', $itemId))
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->whereHas('account', function ($aq) use ($search): void {
                        $aq->where('account_title', 'like', "%{$search}%")
                            ->orWhere('account_code', 'like', "%{$search}%");
                    })
                        ->orWhereHas('city', fn ($cq) => $cq->where('city_name', 'like', "%{$search}%"))
                        ->orWhereHas('item', fn ($iq) => $iq->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('effective_date')
            ->orderByDesc('id');

        if ($request->boolean('print')) {
            $allRates = $query->get();

            return view('prints.master-list', [
                'title' => 'Party Item Rates',
                'columns' => [
                    ['label' => '#', 'align' => 'center'],
                    ['label' => 'Party Account', 'align' => 'left'],
                    ['label' => 'Destination City', 'align' => 'left'],
                    ['label' => 'Item', 'align' => 'left'],
                    ['label' => 'Qty Rate', 'align' => 'right'],
                    ['label' => 'Weight Rate', 'align' => 'right'],
                    ['label' => 'Labour Rate', 'align' => 'right'],
                    ['label' => 'Effective Date', 'align' => 'center'],
                ],
                'rows' => $allRates->values()->map(fn (ItemRate $rate, int $idx): array => [
                    (string) ($idx + 1),
                    $rate->account ? "{$rate->account->account_code} - {$rate->account->account_title}" : '-',
                    $rate->city?->city_name ?? '-',
                    $rate->item?->name ?? '-',
                    number_format((float) $rate->qty_rate, 2),
                    number_format((float) $rate->weight_rate, 2),
                    number_format((float) $rate->labour_rate, 2),
                    $rate->effective_date ? $rate->effective_date->format('d M Y') : '-',
                ])->all(),
            ]);
        }

        $itemRates = $query->paginate(100)->withQueryString();

        $accounts = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_title']);

        $cities = City::query()->orderBy('city_name')->get(['id', 'city_name']);
        $items = Item::query()->orderBy('name')->get(['id', 'name']);

        return view('master.item-rates', [
            'itemRates' => $itemRates,
            'accounts' => $accounts,
            'cities' => $cities,
            'items' => $items,
            'search' => $search,
            'accountId' => $accountId,
            'cityId' => $cityId,
            'itemId' => $itemId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'qty_rate' => ['required', 'numeric', 'min:0'],
            'weight_rate' => ['required', 'numeric', 'min:0'],
            'labour_rate' => ['required', 'numeric', 'min:0'],
            'effective_date' => ['nullable', 'date'],
        ]);

        ItemRate::create([
            'account_id' => (int) $validated['account_id'],
            'city_id' => (int) $validated['city_id'],
            'item_id' => (int) $validated['item_id'],
            'qty_rate' => (float) $validated['qty_rate'],
            'weight_rate' => (float) $validated['weight_rate'],
            'labour_rate' => (float) $validated['labour_rate'],
            'effective_date' => $validated['effective_date'] ?? null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('item-rates.index')->with('success', 'Item rate created successfully.');
    }

    public function update(Request $request, ItemRate $itemRate): RedirectResponse
    {
        $validated = $request->validate([
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'item_id' => ['required', 'integer', 'exists:items,id'],
            'qty_rate' => ['required', 'numeric', 'min:0'],
            'weight_rate' => ['required', 'numeric', 'min:0'],
            'labour_rate' => ['required', 'numeric', 'min:0'],
            'effective_date' => ['nullable', 'date'],
        ]);

        $itemRate->update([
            'account_id' => (int) $validated['account_id'],
            'city_id' => (int) $validated['city_id'],
            'item_id' => (int) $validated['item_id'],
            'qty_rate' => (float) $validated['qty_rate'],
            'weight_rate' => (float) $validated['weight_rate'],
            'labour_rate' => (float) $validated['labour_rate'],
            'effective_date' => $validated['effective_date'] ?? null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('item-rates.index')->with('success', 'Item rate updated successfully.');
    }

    public function destroy(ItemRate $itemRate): RedirectResponse
    {
        try {
            DB::transaction(fn () => $itemRate->delete());
        } catch (\Throwable) {
            return redirect()->route('item-rates.index')->with('error', 'Cannot delete item rate because it is currently in use.');
        }

        return redirect()->route('item-rates.index')->with('success', 'Item rate deleted successfully.');
    }

    public function lookup(Request $request): JsonResponse
    {
        $accountId = (int) $request->query('account_id', 0);
        $cityId = (int) $request->query('city_id', 0);
        $itemId = (int) $request->query('item_id', 0);

        if ($accountId <= 0 || $cityId <= 0 || $itemId <= 0) {
            return response()->json([
                'qty_rate' => 0.0,
                'weight_rate' => 0.0,
                'labour_rate' => 0.0,
            ]);
        }

        $rate = ItemRate::query()
            ->where('account_id', $accountId)
            ->where('city_id', $cityId)
            ->where('item_id', $itemId)
            ->orderByDesc('effective_date')
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'qty_rate' => $rate ? (float) $rate->qty_rate : 0.0,
            'weight_rate' => $rate ? (float) $rate->weight_rate : 0.0,
            'labour_rate' => $rate ? (float) $rate->labour_rate : 0.0,
        ]);
    }
}
