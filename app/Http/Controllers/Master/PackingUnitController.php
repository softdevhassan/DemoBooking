<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\PackingUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PackingUnitController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = PackingUnit::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('details', 'like', "%{$search}%");
                });
            })
            ->orderBy('name');

        if ($request->boolean('print')) {
            $allUnits = $query->get();

            return view('prints.master-list', [
                'title' => 'Packing Units Master List',
                'columns' => [
                    ['label' => '#', 'align' => 'center'],
                    ['label' => 'Unit Name', 'align' => 'left'],
                    ['label' => 'Details', 'align' => 'left'],
                ],
                'rows' => $allUnits->values()->map(fn (PackingUnit $unit, int $idx): array => [
                    (string) ($idx + 1),
                    $unit->name,
                    $unit->details ?? '-',
                ])->all(),
            ]);
        }

        $packingUnits = $query->paginate(100)->withQueryString();

        return view('master.packing-units', [
            'packingUnits' => $packingUnits,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        PackingUnit::create([
            'name' => trim($validated['name']),
            'details' => isset($validated['details']) ? trim($validated['details']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('packing-units.index')->with('success', 'Packing unit created successfully.');
    }

    public function update(Request $request, PackingUnit $packingUnit): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        $packingUnit->update([
            'name' => trim($validated['name']),
            'details' => isset($validated['details']) ? trim($validated['details']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('packing-units.index')->with('success', 'Packing unit updated successfully.');
    }

    public function destroy(PackingUnit $packingUnit): RedirectResponse
    {
        try {
            DB::transaction(fn () => $packingUnit->delete());
        } catch (\Throwable) {
            return redirect()->route('packing-units.index')->with('error', 'Cannot delete packing unit because it is currently in use.');
        }

        return redirect()->route('packing-units.index')->with('success', 'Packing unit deleted successfully.');
    }
}
