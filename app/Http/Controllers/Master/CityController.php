<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\City;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CityController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = City::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('city_name', 'like', "%{$search}%")
                        ->orWhere('warehouse', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('phone2', 'like', "%{$search}%");
                });
            })
            ->orderBy('city_name');

        if ($request->boolean('print')) {
            $allCities = $query->get();

            return view('prints.master-list', [
                'title' => 'Cities & Warehouses',
                'columns' => [
                    ['label' => '#', 'align' => 'center'],
                    ['label' => 'City Name', 'align' => 'left'],
                    ['label' => 'Warehouse / Adda', 'align' => 'left'],
                    ['label' => 'Primary Phone', 'align' => 'left'],
                    ['label' => 'Secondary Phone', 'align' => 'left'],
                ],
                'rows' => $allCities->values()->map(fn (City $city, int $idx): array => [
                    (string) ($idx + 1),
                    $city->city_name,
                    $city->warehouse ?? '-',
                    $city->phone ?? '-',
                    $city->phone2 ?? '-',
                ])->all(),
            ]);
        }

        $cities = $query->paginate(100)->withQueryString();

        return view('master.cities', [
            'cities' => $cities,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'city_name' => ['required', 'string', 'max:255'],
            'warehouse' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'phone2' => ['nullable', 'string', 'max:100'],
        ]);

        City::create([
            'city_name' => trim($validated['city_name']),
            'warehouse' => isset($validated['warehouse']) ? trim($validated['warehouse']) : null,
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'phone2' => isset($validated['phone2']) ? trim($validated['phone2']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('cities.index')->with('success', 'City created successfully.');
    }

    public function update(Request $request, City $city): RedirectResponse
    {
        $validated = $request->validate([
            'city_name' => ['required', 'string', 'max:255'],
            'warehouse' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'phone2' => ['nullable', 'string', 'max:100'],
        ]);

        $city->update([
            'city_name' => trim($validated['city_name']),
            'warehouse' => isset($validated['warehouse']) ? trim($validated['warehouse']) : null,
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'phone2' => isset($validated['phone2']) ? trim($validated['phone2']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('cities.index')->with('success', 'City updated successfully.');
    }

    public function destroy(City $city): RedirectResponse
    {
        try {
            DB::transaction(fn () => $city->delete());
        } catch (\Throwable) {
            return redirect()->route('cities.index')->with('error', 'Cannot delete city because it is referenced by existing records.');
        }

        return redirect()->route('cities.index')->with('success', 'City deleted successfully.');
    }
}
