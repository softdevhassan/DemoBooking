<?php

declare(strict_types=1);

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Receiver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReceiverController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $query = Receiver::query()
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
            $allReceivers = $query->get();

            return view('prints.master-list', [
                'title' => 'Receivers Directory',
                'columns' => [
                    ['label' => '#', 'align' => 'center'],
                    ['label' => 'Receiver Name', 'align' => 'left'],
                    ['label' => 'Phone', 'align' => 'left'],
                    ['label' => 'Address', 'align' => 'left'],
                    ['label' => 'Additional Info', 'align' => 'left'],
                ],
                'rows' => $allReceivers->values()->map(fn (Receiver $receiver, int $idx): array => [
                    (string) ($idx + 1),
                    $receiver->name,
                    $receiver->phone ?? '-',
                    $receiver->address ?? '-',
                    $receiver->info ?? '-',
                ])->all(),
            ]);
        }

        $receivers = $query->paginate(100)->withQueryString();

        return view('master.receivers', [
            'receivers' => $receivers,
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

        Receiver::create([
            'name' => trim($validated['name']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'address' => isset($validated['address']) ? trim($validated['address']) : null,
            'info' => isset($validated['info']) ? trim($validated['info']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('receivers.index')->with('success', 'Receiver created successfully.');
    }

    public function update(Request $request, Receiver $receiver): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:2000'],
            'info' => ['nullable', 'string', 'max:2000'],
        ]);

        $receiver->update([
            'name' => trim($validated['name']),
            'phone' => isset($validated['phone']) ? trim($validated['phone']) : null,
            'address' => isset($validated['address']) ? trim($validated['address']) : null,
            'info' => isset($validated['info']) ? trim($validated['info']) : null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()->route('receivers.index')->with('success', 'Receiver updated successfully.');
    }

    public function destroy(Receiver $receiver): RedirectResponse
    {
        try {
            DB::transaction(fn () => $receiver->delete());
        } catch (\Throwable) {
            return redirect()->route('receivers.index')->with('error', 'Cannot delete receiver because it is referenced by existing bilties.');
        }

        return redirect()->route('receivers.index')->with('success', 'Receiver deleted successfully.');
    }
}
