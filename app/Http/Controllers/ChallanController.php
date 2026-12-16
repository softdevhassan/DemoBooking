<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bilty;
use App\Models\Challan;
use App\Models\City;
use App\Models\Vehicle;
use App\Services\ChallanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class ChallanController extends Controller
{
    public function __construct(
        private readonly ChallanService $challans,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'status', 'vehicle_id', 'from_date', 'to_date']);
        $items = $this->challans->paginate($filters, 100);
        $vehicles = Vehicle::query()->orderBy('vehicle_number')->get(['id', 'vehicle_number', 'driver_name']);
        $isPrint = $request->boolean('print');

        return view('challans.index', compact('items', 'filters', 'vehicles', 'isPrint'));
    }

    public function create(Request $request): View
    {
        $filters = [
            'from_date' => $request->input('from_date'),
            'to_date' => $request->input('to_date'),
            'city_ids' => array_values(array_filter(array_map('intval', (array) $request->input('city_ids', [])))),
            'search' => $request->input('search'),
        ];

        $availableBilties = $this->challans->availableBilties($filters);
        $vehicles = Vehicle::query()->orderBy('vehicle_number')->get(['id', 'vehicle_number', 'driver_name']);
        $cities = City::query()->orderBy('city_name')->get(['id', 'city_name']);

        return view('challans.create', compact('availableBilties', 'vehicles', 'cities', 'filters'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'loading_clerk' => ['nullable', 'string', 'max:255'],
            'challan_date' => ['required', 'date'],
            'city_ids' => ['nullable', 'array'],
            'city_ids.*' => ['integer', 'exists:cities,id'],
            'special_notes' => ['nullable', 'string', 'max:2000'],
            'bilty_ids' => ['nullable', 'array'],
            'bilty_ids.*' => ['integer', 'exists:bilties,id'],
        ]);

        $challan = $this->challans->create($validated, (int) Auth::id());

        return redirect()
            ->route('challans.edit', $challan->id)
            ->with('success', "Challan #{$challan->challan_no} created.");
    }

    public function edit(Request $request, Challan $challan): View
    {
        $breakdown = $this->challans->buildBreakdown($challan);
        $vehicles = Vehicle::query()->orderBy('vehicle_number')->get(['id', 'vehicle_number', 'driver_name']);
        $cities = City::query()->orderBy('city_name')->get(['id', 'city_name']);

        $pickerFilters = [
            'from_date' => $request->input('picker_from_date'),
            'to_date' => $request->input('picker_to_date'),
            'city_ids' => $request->filled('picker_city_id')
                ? [(int) $request->input('picker_city_id')]
                : ($challan->city_ids ?? []),
            'search' => $request->input('picker_search'),
        ];
        $availableBilties = $this->challans->availableBilties($pickerFilters);

        return view('challans.edit', compact(
            'challan',
            'breakdown',
            'vehicles',
            'cities',
            'availableBilties',
            'pickerFilters',
        ));
    }

    public function update(Request $request, Challan $challan): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'loading_clerk' => ['nullable', 'string', 'max:255'],
            'challan_date' => ['required', 'date'],
            'city_ids' => ['nullable', 'array'],
            'city_ids.*' => ['integer', 'exists:cities,id'],
            'special_notes' => ['nullable', 'string', 'max:2000'],
            'delivery_amount' => ['required', 'numeric', 'min:0'],
            'station_delivery_rates' => ['nullable', 'array'],
            'station_delivery_rates.*' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:INCOMPLETE,COMPLETED'],
        ]);

        try {
            $this->challans->update($challan, $validated, (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('challans.edit', $challan->id)
            ->with('success', "Challan #{$challan->challan_no} updated.");
    }

    public function attachBilties(Request $request, Challan $challan): RedirectResponse
    {
        $validated = $request->validate([
            'bilty_ids' => ['required', 'array', 'min:1'],
            'bilty_ids.*' => ['integer', 'exists:bilties,id'],
        ]);

        $count = $this->challans->attachBilties($challan, $validated['bilty_ids'], (int) Auth::id());

        return redirect()
            ->route('challans.edit', $challan->id)
            ->with('success', "{$count} bilty(s) attached to Challan #{$challan->challan_no}.");
    }

    public function detachBilty(Challan $challan, Bilty $bilty): RedirectResponse
    {
        try {
            $this->challans->detachBilty($challan, $bilty, (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('challans.edit', $challan->id)
            ->with('success', "Bilty {$bilty->bilty_no} detached.");
    }

    public function destroy(Challan $challan): RedirectResponse
    {
        try {
            $this->challans->delete($challan, (bool) Auth::user()?->is_super);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('challans.index')
            ->with('success', "Challan #{$challan->challan_no} deleted and bilties detached.");
    }

    public function reverseIndex(Request $request): View
    {
        $filters = $request->only(['search', 'vehicle_id', 'from_date', 'to_date']);
        $items = $this->challans->paginateReversible($filters, 100);
        $vehicles = Vehicle::query()->orderBy('vehicle_number')->get(['id', 'vehicle_number', 'driver_name']);

        return view('challans.reverse', compact('items', 'filters', 'vehicles'));
    }

    public function reverseStore(Challan $challan): RedirectResponse
    {
        try {
            $this->challans->reverse($challan, (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('challans.reverse')
            ->with('success', "Challan #{$challan->challan_no} reverted to INCOMPLETE.");
    }

    public function print(Challan $challan): View
    {
        $breakdown = $this->challans->buildBreakdown($challan);
        $cityNames = City::query()
            ->whereIn('id', $challan->city_ids ?? [])
            ->pluck('city_name')
            ->all();

        return view('prints.challan', compact('challan', 'breakdown', 'cityNames'));
    }
}
