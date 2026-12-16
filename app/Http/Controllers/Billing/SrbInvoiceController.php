<?php

declare(strict_types=1);

namespace App\Http\Controllers\Billing;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\SrbInvoice;
use App\Services\SrbService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class SrbInvoiceController extends Controller
{
    public function __construct(
        private readonly SrbService $srbService,
    ) {}

    public function index(Request $request): View
    {
        $filters = [
            'search' => $request->string('search')->trim()->toString(),
            'party_account_id' => $request->integer('party_account_id') ?: null,
            'date_from' => $request->string('date_from')->trim()->toString(),
            'date_to' => $request->string('date_to')->trim()->toString(),
        ];

        $invoices = $this->srbService->listInvoices($filters);
        $settings = $this->srbService->getSettings();
        $nextInvoiceNo = $this->srbService->nextInvoiceNo();

        $parties = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->where('account_code', 'like', '1.1.3.%')
            ->orderBy('account_title')
            ->get(['id', 'account_code', 'account_title', 'is_srb_party', 'srb_percentage', 'ntn_no', 's_tax_no']);

        $accounts = Account::query()
            ->where('is_header', false)
            ->where('status', 'ACTIVE')
            ->orderBy('account_code')
            ->get(['id', 'account_code', 'account_title']);

        return view('billing.srb-invoices', [
            'invoices' => $invoices,
            'settings' => $settings,
            'nextInvoiceNo' => $nextInvoiceNo,
            'parties' => $parties,
            'accounts' => $accounts,
            'filters' => $filters,
            'printMode' => $request->boolean('print'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_no' => ['nullable', 'string', 'max:100', 'unique:srb_invoices,invoice_no'],
            'invoice_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'party_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'bill_amount' => ['required', 'numeric', 'min:0.01'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'withholding_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'narration' => ['nullable', 'string', 'max:1000'],
        ]);

        $invoice = $this->srbService->createInvoice($validated, (int) auth()->id());

        return redirect()
            ->route('srb-invoices.index')
            ->with('success', "SRB Invoice {$invoice->invoice_no} created and JV posted.");
    }

    public function update(Request $request, SrbInvoice $srbInvoice): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_no' => ['nullable', 'string', 'max:100', Rule::unique('srb_invoices', 'invoice_no')->ignore($srbInvoice->id)],
            'invoice_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'party_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'bill_amount' => ['required', 'numeric', 'min:0.01'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'withholding_tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'narration' => ['nullable', 'string', 'max:1000'],
        ]);

        $invoice = $this->srbService->updateInvoice($srbInvoice, $validated, (int) auth()->id());

        return redirect()
            ->route('srb-invoices.index')
            ->with('success', "SRB Invoice {$invoice->invoice_no} updated successfully.");
    }

    public function destroy(SrbInvoice $srbInvoice): RedirectResponse
    {
        $invoiceNo = $srbInvoice->invoice_no;
        $this->srbService->deleteInvoice($srbInvoice);

        return redirect()
            ->route('srb-invoices.index')
            ->with('success', "SRB Invoice {$invoiceNo} deleted.");
    }

    public function print(SrbInvoice $srbInvoice): View
    {
        $srbInvoice->loadMissing(['partyAccount', 'voucher']);
        $settings = $this->srbService->getSettings();
        $amountInWords = $this->srbService->numberToWords((float) $srbInvoice->total_amount);

        return view('prints.srb-invoice', [
            'invoice' => $srbInvoice,
            'settings' => $settings,
            'amountInWords' => $amountInWords,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'company_name' => ['nullable', 'string', 'max:255'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_phone' => ['nullable', 'string', 'max:100'],
            'company_email' => ['nullable', 'email', 'max:150'],
            'srb_registration_no' => ['nullable', 'string', 'max:100'],
            'ntn_no' => ['nullable', 'string', 'max:100'],
            'next_invoice_no' => ['required', 'integer', 'min:1'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'withholding_tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'default_bill_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'default_bill_amount_type' => ['required', Rule::in(['DR', 'CR'])],
            'default_srb_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'default_srb_amount_type' => ['required', Rule::in(['DR', 'CR'])],
            'default_withholding_account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'default_withholding_amount_type' => ['required', Rule::in(['DR', 'CR'])],
            'fixed_description' => ['required', 'string', 'max:500'],
        ]);

        $this->srbService->updateSettings($validated, (int) auth()->id());

        return redirect()
            ->route('srb-invoices.index')
            ->with('success', 'SRB settings updated successfully.');
    }
}
