<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Sender;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SenderController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = Sender::query()
            ->when($search !== '', function ($q) use ($search): void {
                $q->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('address', 'like', "%{$search}%")
                        ->orWhere('info', 'like', "%{$search}%");
                });
            })
            ->orderBy('name');

        if ($request->boolean('print')) {
            $allSenders = $query->get();

            return view('prints.master-list', [
                'title' => 'Senders Directory',
                'columns' => [
                    ['label' => '#', 'align' => 'center'],
                    ['label' => 'Sender Name', 'align' => 'left'],
                    ['label' => 'Phone', 'align' => 'left'],
                    ['label' => 'Address', 'align' => 'left'],
                    ['label' => 'Additional Info', 'align' => 'left'],
                ],
                'rows' => $allSenders->values()->map(fn (Sender $sender, int $idx): array => [
                    (string) ($idx + 1),
                    $sender->name,
                    $sender->phone ?? '-',
                    $sender->address ?? '-',
                    $sender->info ?? '-',
                ])->all(),
            ]);
        }

        $senders = $query->paginate(100)->withQueryString();

        return view('master.senders', [
            'senders' => $senders,
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'info' => ['nullable', 'string', 'max:2000'],
        ]);

        Sender::create([
            'name' => trim($validated['name']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'address' => isset($validated['address']) ? trim($validated['address']) : null,
            'info' => isset($validated['info']) ? trim($validated['info']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('senders.index')->with('success', 'Sender created successfully.');
    }

    public function update(Request $request, Sender $sender): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'info' => ['nullable', 'string', 'max:2000'],
        ]);

        $sender->update([
            'name' => trim($validated['name']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'address' => isset($validated['address']) ? trim($validated['address']) : null,
            'info' => isset($validated['info']) ? trim($validated['info']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('senders.index')->with('success', 'Sender updated successfully.');
    }

    public function destroy(Sender $sender): RedirectResponse
    {
        try {
            DB::transaction(fn () => $sender->delete());
        } catch (\Throwable) {
            return redirect()->route('senders.index')->with('error', 'Cannot delete sender because it is referenced by existing bilties.');
        }

        return redirect()->route('senders.index')->with('success', 'Sender deleted successfully.');
    }
}
