<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = Item::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('details', 'like', "%{$search}%");
                });
            })
            ->orderBy('name');

        if ($request->boolean('print')) {
            $allItems = $query->get();

            return view('prints.master-list', [
                'title' => 'Items Master List',
                'columns' => [
                    ['label' => '#', 'align' => 'center'],
                    ['label' => 'Item Name', 'align' => 'left'],
                    ['label' => 'Details', 'align' => 'left'],
                ],
                'rows' => $allItems->values()->map(fn (Item $item, int $idx): array => [
                    (string) ($idx + 1),
                    $item->name,
                    $item->details ?? '-',
                ])->all(),
            ]);
        }

        $items = $query->paginate(100)->withQueryString();

        return view('master.items', [
            'items' => $items,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        Item::create([
            'name' => trim($validated['name']),
            'details' => isset($validated['details']) ? trim($validated['details']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('items.index')->with('success', 'Item created successfully.');
    }

    public function update(Request $request, Item $item): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        $item->update([
            'name' => trim($validated['name']),
            'details' => isset($validated['details']) ? trim($validated['details']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('items.index')->with('success', 'Item updated successfully.');
    }

    public function destroy(Item $item): RedirectResponse
    {
        try {
            DB::transaction(fn () => $item->delete());
        } catch (\Throwable) {
            return redirect()->route('items.index')->with('error', 'Cannot delete item because it is referenced by existing records.');
        }

        return redirect()->route('items.index')->with('success', 'Item deleted successfully.');
    }
}
