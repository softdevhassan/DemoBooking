<?php

declare(strict_types=1);

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\PartyBill;
use App\Services\PartyBillService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class PartyBillController extends Controller
{
    public function __construct(
        private readonly PartyBillService $partyBillService,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'party_id' => $request->integer('party_id') ?: null,
            'billing_mode' => $request->string('billing_mode')->trim()->toString(),
            'date_from' => $request->string('date_from')->trim()->toString(),
            'date_to' => $request->string('date_to')->trim()->toString(),
        ];

        $bills = $this->partyBillService->listBills($filters);

        $parties = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->where('account_code', 'like', '1.1.3.%')
            ->orderBy('account_title')
            ->get(['id', 'account_code', 'account_title', 'is_srb_party', 'srb_percentage', 'ntn_no', 's_tax_no']);

        return view('billing.party-bills', [
            'bills' => $bills,
            'parties' => $parties,
            'filters' => $filters,
            'printMode' => $request->boolean('print'),
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'party_id' => ['required', 'integer', 'exists:accounts,id'],
            'billing_mode' => ['nullable', Rule::in(['range', 'monthly'])],
            'billing_month' => ['nullable', 'date_format:Y-m'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date'],
            'editing_bill_id' => ['nullable', 'integer', 'exists:party_bills,id'],
            'srb_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'home_delivery_data' => ['nullable', 'array'],
            'home_delivery_data.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $preview = $this->partyBillService->preview($validated);

        return response()->json([
            'data' => $preview,
            'message' => 'Preview loaded',
            'status' => true,
        ]);
    }

    public function editData(PartyBill $partyBill): JsonResponse
    {
        $preview = $this->partyBillService->preview([
            'party_id' => $partyBill->party_id,
            'billing_mode' => $partyBill->billing_mode,
            'billing_month' => $partyBill->billing_month,
            'period_start' => $partyBill->period_start?->toDateString(),
            'period_end' => $partyBill->period_end?->toDateString(),
            'editing_bill_id' => $partyBill->id,
            'srb_percentage' => $partyBill->srb_percentage,
            'home_delivery_data' => $partyBill->home_delivery_data ?? [],
        ]);

        return response()->json([
            'data' => [
                'bill' => [
                    'id' => $partyBill->id,
                    'bill_no' => $partyBill->bill_no,
                    'party_id' => $partyBill->party_id,
                    'bill_date' => $partyBill->bill_date->toDateString(),
                    'billing_mode' => $partyBill->billing_mode,
                    'billing_month' => $partyBill->billing_month,
                    'period_start' => $partyBill->period_start?->toDateString(),
                    'period_end' => $partyBill->period_end?->toDateString(),
                    'srb_percentage' => (float) $partyBill->srb_percentage,
                    'invoice_title' => $partyBill->invoice_title,
                    'notes' => $partyBill->notes,
                    'bilty_ids' => $partyBill->bilty_ids ?? [],
                    'home_delivery_data' => $partyBill->home_delivery_data ?? [],
                ],
                'preview' => $preview,
            ],
            'message' => 'Party bill loaded',
            'status' => true,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'party_id' => ['required', 'integer', 'exists:accounts,id'],
            'bill_date' => ['required', 'date'],
            'billing_mode' => ['required', Rule::in(['range', 'monthly'])],
            'billing_month' => ['nullable', 'date_format:Y-m'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date'],
            'srb_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'invoice_title' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'bilty_ids' => ['required', 'array', 'min:1'],
            'bilty_ids.*' => ['integer', 'exists:bilties,id'],
            'home_delivery_data' => ['nullable', 'array'],
            'home_delivery_data.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $bill = $this->partyBillService->store($validated, (int) auth()->id());

        return redirect()
            ->route('party-bills.index')
            ->with('success', "Party Bill {$bill->bill_no} created successfully.");
    }

    public function update(Request $request, PartyBill $partyBill): RedirectResponse
    {
        $validated = $request->validate([
            'party_id' => ['required', 'integer', 'exists:accounts,id'],
            'bill_date' => ['required', 'date'],
            'billing_mode' => ['required', Rule::in(['range', 'monthly'])],
            'billing_month' => ['nullable', 'date_format:Y-m'],
            'period_start' => ['nullable', 'date'],
            'period_end' => ['nullable', 'date'],
            'srb_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'invoice_title' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'bilty_ids' => ['required', 'array', 'min:1'],
            'bilty_ids.*' => ['integer', 'exists:bilties,id'],
            'home_delivery_data' => ['nullable', 'array'],
            'home_delivery_data.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $bill = $this->partyBillService->update($partyBill, $validated, (int) auth()->id());

        return redirect()
            ->route('party-bills.index')
            ->with('success', "Party Bill {$bill->bill_no} updated successfully.");
    }

    public function destroy(PartyBill $partyBill): RedirectResponse
    {
        $billNo = $partyBill->bill_no;
        $this->partyBillService->delete($partyBill);

        return redirect()
            ->route('party-bills.index')
            ->with('success', "Party Bill {$billNo} deleted.");
    }

    public function print(PartyBill $partyBill): View
    {
        $partyBill->loadMissing([
            'party',
            'creator',
            'bilties' => fn ($q) => $q->orderBy('bilty_date')->orderBy('id'),
            'bilties.city',
            'bilties.sender',
            'bilties.receiver',
            'bilties.entries.item',
            'bilties.entries.packingUnit',
        ]);

        $amountInWords = $this->partyBillService->numberToWords((float) $partyBill->grand_total);

        return view('prints.report-party', [
            'bill' => $partyBill,
            'amountInWords' => $amountInWords,
        ]);
    }

    public function printCityWise(PartyBill $partyBill): View
    {
        $partyBill->loadMissing([
            'party',
            'creator',
            'bilties' => fn ($q) => $q->orderBy('bilty_date')->orderBy('id'),
            'bilties.city',
            'bilties.sender',
            'bilties.receiver',
            'bilties.entries.item',
        ]);

        $hdMap = is_array($partyBill->home_delivery_data) ? $partyBill->home_delivery_data : [];

        $cityGroups = $partyBill->bilties
            ->groupBy(fn ($b): string => $b->city?->city_name ?? 'Unspecified')
            ->map(function ($group, string $cityName) use ($hdMap): array {
                $qty = 0.0;
                $weight = 0.0;
                $freight = 0.0;
                $hd = 0.0;

                foreach ($group as $b) {
                    $qty += (float) $b->entries->sum('qty');
                    $weight += (float) $b->entries->sum('weight');
                    $freight += (float) $b->sub_total;
                    $hd += array_key_exists((string) $b->id, $hdMap)
                        ? (float) $hdMap[(string) $b->id]
                        : (float) $b->home_delivery;
                }

                return [
                    'city_name' => $cityName,
                    'bilties' => $group,
                    'count' => $group->count(),
                    'qty' => round($qty, 2),
                    'weight' => round($weight, 2),
                    'freight' => round($freight, 2),
                    'home_delivery' => round($hd, 2),
                    'total' => round($freight + $hd, 2),
                ];
            })
            ->sortKeys()
            ->values();

        $amountInWords = $this->partyBillService->numberToWords((float) $partyBill->grand_total);

        return view('prints.report-party-city', [
            'bill' => $partyBill,
            'cityGroups' => $cityGroups,
            'amountInWords' => $amountInWords,
        ]);
    }
}
