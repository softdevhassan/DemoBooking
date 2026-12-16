<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VehicleController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = Vehicle::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('vehicle_number', 'like', "%{$search}%")
                        ->orWhere('driver_name', 'like', "%{$search}%")
                        ->orWhere('driver_phone', 'like', "%{$search}%");
                });
            })
            ->orderBy('vehicle_number');

        if ($request->boolean('print')) {
            $allVehicles = $query->get();

            return view('prints.master-list', [
                'title' => 'Vehicles & Drivers Directory',
                'columns' => [
                    ['label' => '#', 'align' => 'center'],
                    ['label' => 'Vehicle Number', 'align' => 'left'],
                    ['label' => 'Driver Name', 'align' => 'left'],
                    ['label' => 'Driver Phone', 'align' => 'left'],
                ],
                'rows' => $allVehicles->values()->map(fn (Vehicle $vehicle, int $idx): array => [
                    (string) ($idx + 1),
                    $vehicle->vehicle_number,
                    $vehicle->driver_name ?? '-',
                    $vehicle->driver_phone ?? '-',
                ])->all(),
            ]);
        }

        $vehicles = $query->paginate(100)->withQueryString();

        return view('master.vehicles', [
            'vehicles' => $vehicles,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_number' => ['required', 'string', 'max:255'],
            'driver_name' => ['nullable', 'string', 'max:255'],
            'driver_phone' => ['nullable', 'string', 'max:100'],
        ]);

        Vehicle::create([
            'vehicle_number' => strtoupper(trim($validated['vehicle_number'])),
            'driver_name' => isset($validated['driver_name']) ? trim($validated['driver_name']) : null,
            'driver_phone' => isset($validated['driver_phone']) ? trim($validated['driver_phone']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('vehicles.index')->with('success', 'Vehicle created successfully.');
    }

    public function update(Request $request, Vehicle $vehicle): RedirectResponse
    {
        $validated = $request->validate([
            'vehicle_number' => ['required', 'string', 'max:255'],
            'driver_name' => ['nullable', 'string', 'max:255'],
            'driver_phone' => ['nullable', 'string', 'max:100'],
        ]);

        $vehicle->update([
            'vehicle_number' => strtoupper(trim($validated['vehicle_number'])),
            'driver_name' => isset($validated['driver_name']) ? trim($validated['driver_name']) : null,
            'driver_phone' => isset($validated['driver_phone']) ? trim($validated['driver_phone']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('vehicles.index')->with('success', 'Vehicle updated successfully.');
    }

    public function destroy(Vehicle $vehicle): RedirectResponse
    {
        try {
            DB::transaction(fn () => $vehicle->delete());
        } catch (\Throwable) {
            return redirect()->route('vehicles.index')->with('error', 'Cannot delete vehicle because it is referenced by existing challans or dispatches.');
        }

        return redirect()->route('vehicles.index')->with('success', 'Vehicle deleted successfully.');
    }
}
