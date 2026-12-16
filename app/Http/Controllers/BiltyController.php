<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Bilty;
use App\Models\PackingUnit;
use App\Services\BiltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

final class BiltyController extends Controller
{
    public function __construct(
        private readonly BiltyService $service,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only([
            'search',
            'bilty_status',
            'bilty_type',
            'city_id',
            'account_id',
            'from_date',
            'to_date',
        ]);

        $printMode = $request->boolean('print');

        return view('bilties.index', [
            'bilties' => $this->service->list($filters, ! $printMode),
            'filters' => $filters,
            'options' => $this->service->getFilterOptions(),
            'printMode' => $printMode,
        ]);
    }

    public function create(Request $request): View
    {
        $type = strtoupper((string) $request->query('type', 'AUTOMATIC'));
        if (! in_array($type, ['AUTOMATIC', 'MANUAL'], true)) {
            $type = 'AUTOMATIC';
        }

        return view('bilties.form', array_merge(
            $this->service->getFormContext(),
            [
                'bilty' => null,
                'defaultType' => $type,
            ]
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $bilty = $this->service->create($validated, (int) $request->user()->id);

        if ($request->boolean('save_and_new')) {
            return redirect()
                ->route('bilties.create', ['type' => strtolower($bilty->bilty_type)])
                ->with('success', "Bilty {$bilty->bilty_no} saved. Ready for next entry.");
        }

        return redirect()
            ->route('bilties.show', $bilty)
            ->with('success', "Bilty {$bilty->bilty_no} created successfully.");
    }

    public function show(Bilty $bilty): View
    {
        $bilty->load([
            'entries.item',
            'entries.packingUnit',
            'city',
            'forwardedCity',
            'sender',
            'receiver',
            'account',
            'branch',
            'challan',
            'partyBill',
            'updater',
        ]);

        return view('bilties.show', compact('bilty'));
    }

    public function edit(Bilty $bilty): View
    {
        $bilty->load(['entries.item', 'sender', 'receiver']);

        return view('bilties.form', array_merge(
            $this->service->getFormContext(),
            [
                'bilty' => $bilty,
                'defaultType' => $bilty->bilty_type,
            ]
        ));
    }

    public function update(Request $request, Bilty $bilty): RedirectResponse
    {
        $validated = $this->validatePayload($request);
        $bilty = $this->service->update($bilty, $validated, (int) $request->user()->id);

        return redirect()
            ->route('bilties.show', $bilty)
            ->with('success', "Bilty {$bilty->bilty_no} updated successfully.");
    }

    public function print(Bilty $bilty): View
    {
        $bilty->load([
            'entries.item',
            'entries.packingUnit',
            'city',
            'forwardedCity',
            'sender',
            'receiver',
            'account',
            'branch',
        ]);

        return view('prints.bilty', compact('bilty'));
    }

    public function toggleCancel(Request $request, Bilty $bilty): RedirectResponse
    {
        try {
            $updated = $this->service->toggleCancel($bilty, (int) $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $msg = $updated->is_cancelled
            ? "Bilty {$updated->bilty_no} cancelled."
            : "Bilty {$updated->bilty_no} restored.";

        return back()->with('success', $msg);
    }

    public function destroy(Request $request, Bilty $bilty): RedirectResponse
    {
        $no = $bilty->bilty_no;

        try {
            $this->service->delete($bilty, (bool) $request->user()?->is_super);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('bilties.index')
            ->with('success', "Bilty {$no} deleted.");
    }

    public function fixDate(Request $request): JsonResponse
    {
        $date = trim((string) $request->input('date', ''));
        if ($date !== '') {
            session(['fixed_bilty_date' => $date]);
        } else {
            session()->forget('fixed_bilty_date');
        }

        return response()->json([
            'status' => true,
            'fixed_date' => session('fixed_bilty_date'),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request): array
    {
        $entries = $request->input('entries', []);
        foreach ($entries as $index => $entry) {
            $customUnit = trim((string) ($entry['custom_packing_unit_name'] ?? ''));
            if ($customUnit !== '') {
                $unit = PackingUnit::query()->firstOrCreate(['name' => $customUnit], ['updated_by' => $request->user()?->id]);
                $entries[$index]['packing_unit_id'] = $unit->id;
            }
        }
        $request->merge(['entries' => $entries]);

        return $request->validate([
            'bilty_type' => ['required', 'in:AUTOMATIC,MANUAL'],
            'bilty_no' => ['nullable', 'string', 'max:50'],
            'bilty_date' => ['required', 'date'],
            'fix_date' => ['nullable', 'boolean'],
            'settlement_mode' => ['required', 'in:TO_PAY,PAID'],
            'city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'custom_city_name' => ['nullable', 'string', 'max:255'],
            'forwarded_city_id' => ['nullable', 'integer', 'exists:cities,id'],
            'custom_forwarded_city_name' => ['nullable', 'string', 'max:255'],
            'sender_id' => ['nullable', 'integer', 'exists:senders,id'],
            'custom_sender_name' => ['nullable', 'string', 'max:255'],
            'custom_sender_phone' => ['nullable', 'string', 'max:100'],
            'receiver_id' => ['nullable', 'integer', 'exists:receivers,id'],
            'custom_receiver_name' => ['nullable', 'string', 'max:255'],
            'custom_receiver_phone' => ['nullable', 'string', 'max:100'],
            'account_id' => ['required', 'integer', 'exists:accounts,id'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'dc_mark' => ['nullable', 'string', 'max:255'],
            'bilty_remarks' => ['nullable', 'string', 'max:2000'],
            'lifter' => ['nullable', 'numeric', 'min:0'],
            'mazdori' => ['nullable', 'numeric', 'min:0'],
            'bilty' => ['nullable', 'numeric', 'min:0'],
            'other_exp' => ['nullable', 'numeric', 'min:0'],
            'home_delivery' => ['nullable', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'paid' => ['nullable', 'numeric', 'min:0'],
            'entries' => ['required', 'array', 'min:1'],
            'entries.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'entries.*.packing_unit_id' => ['required', 'integer', 'exists:packing_units,id'],
            'entries.*.custom_packing_unit_name' => ['nullable', 'string', 'max:100'],
            'entries.*.qty' => ['nullable', 'numeric', 'min:0'],
            'entries.*.qty_rate' => ['nullable', 'numeric', 'min:0'],
            'entries.*.weight' => ['nullable', 'numeric', 'min:0'],
            'entries.*.weight_rate' => ['nullable', 'numeric', 'min:0'],
            'entries.*.details' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
