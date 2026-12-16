<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exports\GenericArrayExport;
use App\Models\Account;
use App\Models\City;
use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function incomeStatement(Request $request): View|BinaryFileResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'include_paid_parties' => ['nullable', 'boolean'],
            'print' => ['nullable'],
            'export' => ['nullable', 'in:excel'],
        ]);

        $fromDate = $validated['from_date'] ?? now()->startOfMonth()->toDateString();
        $toDate = $validated['to_date'] ?? now()->toDateString();
        $includePaidParties = (bool) ($validated['include_paid_parties'] ?? false);

        $data = $this->reports->incomeStatement($fromDate, $toDate, $includePaidParties);

        if (($validated['export'] ?? null) === 'excel') {
            $rows = [];
            foreach ($data['revenue_rows'] as $r) {
                $rows[] = ['Revenue', $r['account_code'], $r['account_title'], $r['amount']];
            }
            $rows[] = ['', '', 'Total Revenue', $data['total_revenue']];

            foreach ($data['main_expense_rows'] as $r) {
                $rows[] = ['Main Expense', $r['account_code'], $r['account_title'], $r['amount']];
            }
            $rows[] = ['', '', 'Total Main Expenses', $data['total_main_expenses']];

            foreach ($data['other_expense_rows'] as $r) {
                $rows[] = ['Other Expense', $r['account_code'], $r['account_title'], $r['amount']];
            }
            $rows[] = ['', '', 'Total Other Expenses', $data['total_other_expenses']];
            $rows[] = ['', '', 'Total Expenses', $data['total_expenses']];
            $rows[] = ['', '', $data['is_profit'] ? 'Net Profit' : 'Net Loss', $data['net_profit']];

            return Excel::download(
                new GenericArrayExport(['Section', 'Account Code', 'Account Title', 'Amount (PKR)'], $rows, 'Income Statement'),
                "income-statement-{$fromDate}-to-{$toDate}.xlsx"
            );
        }

        if ($request->boolean('print')) {
            return view('prints.income-statement', ['report' => $data]);
        }

        return view('reports.income-statement', ['report' => $data]);
    }

    public function trialBalanceSimple(Request $request): View|BinaryFileResponse
    {
        $validated = $request->validate([
            'as_of_date' => ['nullable', 'date'],
            'include_zero' => ['nullable', 'boolean'],
            'print' => ['nullable'],
            'export' => ['nullable', 'in:excel'],
        ]);

        $asOfDate = $validated['as_of_date'] ?? now()->toDateString();
        $includeZero = (bool) ($validated['include_zero'] ?? false);

        $data = $this->reports->trialBalanceSimple($asOfDate, $includeZero);

        if (($validated['export'] ?? null) === 'excel') {
            $rows = [];
            foreach ($data['rows'] as $r) {
                $indent = str_repeat('  ', max(0, $r['level'] - 1));
                $rows[] = [
                    $r['account_code'],
                    $indent.$r['account_title'],
                    $r['level'],
                    $r['closing_dr'] > 0 ? $r['closing_dr'] : 0,
                    $r['closing_cr'] > 0 ? $r['closing_cr'] : 0,
                ];
            }
            $rows[] = ['', 'Grand Total', '', $data['total_dr'], $data['total_cr']];

            return Excel::download(
                new GenericArrayExport(['Code', 'Account Title', 'Level', 'Debit (PKR)', 'Credit (PKR)'], $rows, 'Trial Balance'),
                "trial-balance-simple-{$asOfDate}.xlsx"
            );
        }

        if ($request->boolean('print')) {
            return view('prints.trial-balance-simple', ['report' => $data]);
        }

        return view('reports.trial-balance-simple', ['report' => $data]);
    }

    public function trialBalanceComparative(Request $request): View|BinaryFileResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'include_zero' => ['nullable', 'boolean'],
            'print' => ['nullable'],
            'export' => ['nullable', 'in:excel'],
        ]);

        $fromDate = $validated['from_date'] ?? now()->startOfMonth()->toDateString();
        $toDate = $validated['to_date'] ?? now()->toDateString();
        $includeZero = (bool) ($validated['include_zero'] ?? false);

        $data = $this->reports->trialBalanceComparative($fromDate, $toDate, $includeZero);

        if (($validated['export'] ?? null) === 'excel') {
            $rows = [];
            foreach ($data['rows'] as $r) {
                $indent = str_repeat('  ', max(0, $r['level'] - 1));
                $rows[] = [
                    $r['account_code'],
                    $indent.$r['account_title'],
                    $r['opening_dr'],
                    $r['opening_cr'],
                    $r['period_dr'],
                    $r['period_cr'],
                    $r['closing_dr'],
                    $r['closing_cr'],
                ];
            }
            $t = $data['totals'];
            $rows[] = [
                '',
                'Grand Total',
                $t['opening_dr'],
                $t['opening_cr'],
                $t['period_dr'],
                $t['period_cr'],
                $t['closing_dr'],
                $t['closing_cr'],
            ];

            return Excel::download(
                new GenericArrayExport(
                    ['Code', 'Account Title', 'Open DR', 'Open CR', 'Period DR', 'Period CR', 'Close DR', 'Close CR'],
                    $rows,
                    'Comparative Trial Balance'
                ),
                "trial-balance-comparative-{$fromDate}-to-{$toDate}.xlsx"
            );
        }

        if ($request->boolean('print')) {
            return view('prints.trial-balance-comparative', ['report' => $data]);
        }

        return view('reports.trial-balance-comparative', ['report' => $data]);
    }

    public function dailyBilties(Request $request): View|BinaryFileResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'city_id' => ['nullable', 'integer'],
            'bilty_status' => ['nullable', 'in:PAID,TO_PAY'],
            'bilty_type' => ['nullable', 'in:AUTOMATIC,MANUAL'],
            'include_cancelled' => ['nullable', 'boolean'],
            'print' => ['nullable'],
            'export' => ['nullable', 'in:excel'],
        ]);

        $filters['from_date'] = $filters['from_date'] ?? now()->toDateString();
        $filters['to_date'] = $filters['to_date'] ?? now()->toDateString();

        $isExportOrPrint = ($filters['export'] ?? null) === 'excel' || $request->boolean('print');
        $result = $this->reports->dailyBilties($filters, ! $isExportOrPrint);

        if (($filters['export'] ?? null) === 'excel') {
            $rows = [];
            foreach ($result['items'] as $b) {
                $rows[] = [
                    $b->bilty_no,
                    $b->bilty_date?->format('Y-m-d'),
                    $b->city?->city_name ?? '-',
                    $b->sender?->name ?? '-',
                    $b->receiver?->name ?? '-',
                    $b->account?->account_title ?? '-',
                    $b->bilty_status,
                    $b->bilty_type,
                    (float) $b->sub_total,
                    (float) $b->discount,
                    (float) $b->paid,
                    (float) $b->due,
                ];
            }

            return Excel::download(
                new GenericArrayExport(
                    ['Bilty No', 'Date', 'City', 'Sender', 'Receiver', 'Account', 'Status', 'Type', 'Sub Total', 'Discount', 'Paid', 'Due'],
                    $rows,
                    'Daily Bilties'
                ),
                "daily-bilties-{$filters['from_date']}-to-{$filters['to_date']}.xlsx"
            );
        }

        if ($request->boolean('print')) {
            return view('prints.report-bilties', [
                'title' => 'Daily Bilties Report',
                'items' => $result['items'],
                'summary' => $result['summary'],
                'filters' => $filters,
            ]);
        }

        return view('reports.daily-bilties', [
            'items' => $result['items'],
            'summary' => $result['summary'],
            'filters' => $filters,
            'cities' => City::query()->orderBy('city_name')->get(['id', 'city_name']),
        ]);
    }

    public function pendingBilties(Request $request): View|BinaryFileResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'city_id' => ['nullable', 'integer'],
            'print' => ['nullable'],
            'group_city' => ['nullable', 'boolean'],
            'export' => ['nullable', 'in:excel'],
        ]);

        $isExportOrPrint = ($filters['export'] ?? null) === 'excel' || $request->boolean('print');
        $result = $this->reports->pendingBilties($filters, ! $isExportOrPrint);

        if (($filters['export'] ?? null) === 'excel') {
            $rows = [];
            foreach ($result['items'] as $b) {
                $rows[] = [
                    $b->city?->city_name ?? '-',
                    $b->bilty_no,
                    $b->bilty_date?->format('Y-m-d'),
                    $b->sender?->name ?? '-',
                    $b->receiver?->name ?? '-',
                    $b->bilty_status,
                    (float) $b->sub_total,
                    (float) $b->paid,
                    (float) $b->due,
                ];
            }

            return Excel::download(
                new GenericArrayExport(
                    ['City', 'Bilty No', 'Date', 'Sender', 'Receiver', 'Status', 'Sub Total', 'Paid', 'Due'],
                    $rows,
                    'Pending Bilties'
                ),
                'pending-bilties-'.now()->toDateString().'.xlsx'
            );
        }

        if ($request->boolean('print')) {
            if ($request->boolean('group_city')) {
                return view('prints.pending-bilties-city', [
                    'items' => $result['items'],
                    'citySummary' => $result['city_summary'],
                    'summary' => $result['summary'],
                    'filters' => $filters,
                ]);
            }

            return view('prints.report-bilties', [
                'title' => 'Pending (Unchallaned) Bilties Report',
                'items' => $result['items'],
                'summary' => $result['summary'],
                'filters' => $filters,
            ]);
        }

        return view('reports.pending-bilties', [
            'items' => $result['items'],
            'citySummary' => $result['city_summary'],
            'summary' => $result['summary'],
            'filters' => $filters,
            'cities' => City::query()->orderBy('city_name')->get(['id', 'city_name']),
        ]);
    }

    public function cashbook(Request $request): View|BinaryFileResponse
    {
        return $this->handleCashReport('cashbook', $request);
    }

    public function pettycash(Request $request): View|BinaryFileResponse
    {
        return $this->handleCashReport('pettycash', $request);
    }

    public function challans(Request $request): View
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'status' => ['nullable', 'in:INCOMPLETE,COMPLETED,PENDING'],
        ]);

        $data = $this->reports->challansReport($filters);

        return view('prints.report-challans', [
            'items' => $data['items'],
            'summary' => $data['summary'],
            'filters' => $filters,
        ]);
    }

    public function vouchers(Request $request): View
    {
        $filters = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'voucher_type' => ['nullable', 'in:JV,CV,DV,CB,PC'],
        ]);

        $data = $this->reports->vouchersReport($filters);

        return view('prints.report-vouchers', [
            'items' => $data['items'],
            'summary' => $data['summary'],
            'filters' => $filters,
        ]);
    }

    private function handleCashReport(string $mode, Request $request): View|BinaryFileResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'account_id' => ['nullable', 'integer'],
            'print' => ['nullable'],
            'export' => ['nullable', 'in:excel'],
        ]);

        $filters['from_date'] = $filters['from_date'] ?? now()->startOfMonth()->toDateString();
        $filters['to_date'] = $filters['to_date'] ?? now()->toDateString();

        $isExportOrPrint = ($filters['export'] ?? null) === 'excel' || $request->boolean('print');
        $result = $this->reports->cashLedgerReport($mode, $filters, ! $isExportOrPrint);
        $title = $mode === 'pettycash' ? 'Petty Cash Report' : 'Cash Book Report';

        if (($filters['export'] ?? null) === 'excel') {
            $rows = [];
            foreach ($result['items'] as $entry) {
                $rows[] = [
                    $entry->transaction_date?->format('Y-m-d'),
                    $entry->voucher?->voucher_no ?? $entry->transaction_type,
                    $entry->account?->account_title ?? '-',
                    $entry->description ?? '-',
                    (float) $entry->debit_amount,
                    (float) $entry->credit_amount,
                ];
            }

            return Excel::download(
                new GenericArrayExport(
                    ['Date', 'Voucher / Ref', 'Account', 'Description', 'Debit (In)', 'Credit (Out)'],
                    $rows,
                    $title
                ),
                "{$mode}-report-{$filters['from_date']}-to-{$filters['to_date']}.xlsx"
            );
        }

        if ($request->boolean('print')) {
            return view('prints.report-vouchers', [
                'title' => $title,
                'entries' => $result['items'],
                'summary' => $result['summary'],
                'filters' => $filters,
                'isLedgerMode' => true,
            ]);
        }

        return view('reports.'.$mode, [
            'items' => $result['items'],
            'accounts' => $result['accounts'],
            'summary' => $result['summary'],
            'filters' => $filters,
        ]);
    }
}
