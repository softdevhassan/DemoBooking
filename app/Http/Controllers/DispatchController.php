<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Challan;
use App\Models\City;
use App\Models\TruckDispatch;
use App\Models\Vehicle;
use App\Services\DispatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use InvalidArgumentException;

class DispatchController extends Controller
{
    public function __construct(
        private readonly DispatchService $dispatches,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'status', 'vehicle_id', 'from_date', 'to_date']);
        $items = $this->dispatches->paginate($filters, 100);
        $pendingGroups = $this->dispatches->pendingCompletedByVehicle();
        $vehicles = Vehicle::query()->orderBy('vehicle_number')->get(['id', 'vehicle_number', 'driver_name']);
        $isPrint = $request->boolean('print');

        return view('dispatches.index', compact('items', 'pendingGroups', 'filters', 'vehicles', 'isPrint'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'dispatch_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'challan_ids' => ['nullable', 'array'],
            'challan_ids.*' => ['integer', 'exists:challans,id'],
        ]);

        $dispatch = $this->dispatches->create($validated, (int) Auth::id());

        return redirect()
            ->route('dispatches.edit', $dispatch->id)
            ->with('success', "Dispatch #{$dispatch->id} created.");
    }

    public function edit(TruckDispatch $dispatch): View
    {
        $dispatch->load(['vehicle', 'challans.vehicle', 'challans.bilties']);
        $vehicles = Vehicle::query()->orderBy('vehicle_number')->get(['id', 'vehicle_number', 'driver_name']);
        $cities = City::query()->orderBy('city_name')->get(['id', 'city_name']);
        $availableChallans = $this->dispatches->availableCompletedChallans();
        $collective = array_merge(
            $this->dispatches->defaultCollective(),
            (array) ($dispatch->json_values['collective'] ?? [])
        );

        return view('dispatches.edit', compact(
            'dispatch',
            'vehicles',
            'cities',
            'availableChallans',
            'collective',
        ));
    }

    public function update(Request $request, TruckDispatch $dispatch): RedirectResponse
    {
        $validated = $request->validate([
            'dispatch_date' => ['required', 'date'],
            'vehicle_id' => ['required', 'integer', 'exists:vehicles,id'],
            'remarks' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:DRAFT,PENDING,DISPATCHED'],
            'challans' => ['nullable', 'array'],
            'challans.*.delivery_amount' => ['nullable', 'numeric', 'min:0'],
            'challans.*.challan_amount' => ['nullable', 'numeric', 'min:0'],
            'collective' => ['nullable', 'array'],
            'collective.challan_ki_raqam' => ['nullable', 'numeric'],
            'collective.gariyon_ka_kharcha' => ['nullable', 'numeric'],
            'collective.sabka_custom_akhrajaat' => ['nullable', 'numeric'],
            'collective.mojuda_custom_akhrajaat' => ['nullable', 'numeric'],
            'collective.mojuda_gari_commission' => ['nullable', 'numeric'],
            'collective.selected_city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'collective.sabka_gari_commission' => ['nullable', 'numeric'],
            'collective.manshiyana_commission' => ['nullable', 'numeric'],
            'collective.deegar_katoti' => ['nullable', 'numeric'],
            'collective.deegar_shehr_peshgi' => ['nullable', 'numeric'],
            'collective.sabka_kat_akhrajaat' => ['nullable', 'numeric'],
            'collective.sabka_gari_bohnj' => ['nullable', 'numeric'],
        ]);

        $this->dispatches->update($dispatch, $validated, (int) Auth::id());

        return redirect()
            ->route('dispatches.edit', $dispatch->id)
            ->with('success', "Dispatch #{$dispatch->id} saved.");
    }

    public function attachChallans(Request $request, TruckDispatch $dispatch): RedirectResponse
    {
        $validated = $request->validate([
            'challan_ids' => ['required', 'array', 'min:1'],
            'challan_ids.*' => ['integer', 'exists:challans,id'],
        ]);

        $count = $this->dispatches->attachChallans($dispatch, $validated['challan_ids'], (int) Auth::id());

        return redirect()
            ->route('dispatches.edit', $dispatch->id)
            ->with('success', "{$count} challan(s) attached to Dispatch #{$dispatch->id}.");
    }

    public function detachChallan(TruckDispatch $dispatch, Challan $challan): RedirectResponse
    {
        try {
            $this->dispatches->detachChallan($dispatch, $challan, (int) Auth::id());
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('dispatches.edit', $dispatch->id)
            ->with('success', "Challan #{$challan->challan_no} detached.");
    }

    public function destroy(TruckDispatch $dispatch): RedirectResponse
    {
        try {
            $this->dispatches->delete($dispatch, (bool) Auth::user()?->is_super);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('dispatches.index')
            ->with('success', "Dispatch #{$dispatch->id} deleted and challans detached.");
    }

    public function print(TruckDispatch $dispatch): View
    {
        $dispatch->load(['vehicle', 'challans.vehicle', 'challans.bilties.city', 'challans.bilties.entries']);
        $collective = array_merge(
            $this->dispatches->defaultCollective(),
            (array) ($dispatch->json_values['collective'] ?? [])
        );

        $selectedCity = ! empty($collective['selected_city_id'])
            ? City::query()->find((int) $collective['selected_city_id'])
            : null;

        return view('prints.dispatch', compact('dispatch', 'collective', 'selectedCity'));
    }
}
