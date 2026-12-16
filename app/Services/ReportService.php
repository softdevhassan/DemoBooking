<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Account;
use App\Models\Backup;
use App\Models\Branch;
use App\Models\Bilty;
use App\Models\Challan;
use App\Models\LedgerEntry;
use App\Models\User;
use App\Models\Voucher;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class ReportService
{
    /**
     * Build dashboard KPIs, Chart.js datasets, security notice flags, and latest bilties.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(string $fromDate, string $toDate, int $trendDays = 14, ?User $user = null): array
    {
        $start = Carbon::parse($fromDate)->startOfDay();
        $end = Carbon::parse($toDate)->endOfDay();
        $trendDays = in_array($trendDays, [7, 14], true) ? $trendDays : 14;

        $base = Bilty::query()
            ->where('is_cancelled', false)
            ->whereBetween('bilty_date', [$start, $end]);

        $totalShipments = (int) (clone $base)->count();
        $freightBilled = (float) (clone $base)->sum('sub_total');
        $spotCashCollected = (float) (clone $base)->sum('paid');
        $receivables = (float) (clone $base)
            ->where(function (Builder $q): void {
                $q->where('bilty_status', 'TO_PAY')
                    ->orWhere('not_pay', true);
            })
            ->sum(DB::raw('sub_total - discount - paid'));

        // Chart 1: Last 7 or 14 Days Freight Revenue Bar Chart
        $trendEnd = Carbon::parse($toDate)->endOfDay();
        $trendStart = $trendEnd->copy()->subDays($trendDays - 1)->startOfDay();

        $dailyRows = Bilty::query()
            ->where('is_cancelled', false)
            ->whereBetween('bilty_date', [$trendStart, $trendEnd])
            ->selectRaw('DATE(bilty_date) as dt, COALESCE(SUM(sub_total), 0) as total')
            ->groupBy('dt')
            ->pluck('total', 'dt');

        $barLabels = [];
        $barValues = [];
        $cursor = $trendStart->copy();
        while ($cursor->lte($trendEnd)) {
            $key = $cursor->toDateString();
            $barLabels[] = $cursor->format('d M');
            $barValues[] = (float) ($dailyRows[$key] ?? 0.0);
            $cursor->addDay();
        }

        $revenueBarChart = [
            'type' => 'bar',
            'labels' => array_values($barLabels),
            'datasets' => [
                [
                    'label' => 'Freight Revenue (PKR)',
                    'data' => array_values($barValues),
                ],
            ],
        ];

        // Chart 2: Settlement Mix Doughnut Chart
        $toPayTotal = (float) (clone $base)
            ->where('bilty_status', 'TO_PAY')
            ->where('not_pay', false)
            ->sum('sub_total');

        $paidTotal = (float) (clone $base)
            ->where('bilty_status', 'PAID')
            ->where('not_pay', false)
            ->sum('sub_total');

        $hasSettlementData = ($toPayTotal + $paidTotal) > 0;

        $settlementDoughnutChart = [
            'type' => 'doughnut',
            'labels' => ['To-Pay', 'Paid (Cash)'],
            'datasets' => $hasSettlementData
                ? [
                    [
                        'label' => 'Settlement Mix (PKR)',
                        'data' => [
                            (float) round($toPayTotal, 2),
                            (float) round($paidTotal, 2),
                        ],
                    ],
                ]
                : [],
        ];

        $latestBilties = Bilty::query()
            ->with(['city', 'sender', 'receiver', 'account'])
            ->latest('bilty_date')
            ->latest('id')
            ->limit(10)
            ->get();

        $mustChangePassword = (bool) ($user?->must_change_password ?? false);
        $backupOverdue = false;
        if (Schema::hasTable('backups')) {
            $backupOverdue = ! Backup::query()
                ->where('created_at', '>=', now()->subDays(7))
                ->exists();
        }

        return [
            'kpis' => [
                'total_shipments' => $totalShipments,
                'freight_billed' => $freightBilled,
                'spot_cash_collected' => $spotCashCollected,
                'receivables' => $receivables,
            ],
            'revenueBarChart' => $revenueBarChart,
            'settlementDoughnutChart' => $settlementDoughnutChart,
            'latestBilties' => $latestBilties,
            'securityNotice' => [
                'show' => $mustChangePassword || $backupOverdue,
                'must_change_password' => $mustChangePassword,
                'backup_overdue' => $backupOverdue,
            ],
        ];
    }

    /**
     * Income Statement (Profit & Loss):
     * - Revenue: 5.* (CR - DR), plus optional Paid Parties / Spot Cash collections
     * - Main Expenses: 4.1.1.* (DR - CR)
     * - Other Expenses: 4.1.2.* (DR - CR)
     * - Explicitly excludes 4.2.% (Tax Deductions / SRB & WHT)
     *
     * @return array<string, mixed>
     */
    public function incomeStatement(string $fromDate, string $toDate, bool $includePaidParties = false): array
    {
        $ledgerSums = LedgerEntry::query()
            ->whereBetween('transaction_date', [$fromDate, $toDate])
            ->selectRaw('account_id, COALESCE(SUM(debit_amount), 0) as total_dr, COALESCE(SUM(credit_amount), 0) as total_cr')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $revenueAccounts = Account::query()
            ->where('is_header', false)
            ->where(function (Builder $q): void {
                $q->where('account_code', 'like', '5.%')
                    ->orWhere('account_type', 'REVENUE');
            })
            ->orderBy('position')
            ->orderBy('account_code')
            ->get();

        $revenueRows = [];
        $totalRevenue = 0.0;
        foreach ($revenueAccounts as $acc) {
            $row = $ledgerSums->get($acc->id);
            $dr = (float) ($row->total_dr ?? 0.0);
            $cr = (float) ($row->total_cr ?? 0.0);
            $amount = round($cr - $dr, 2);
            if ($amount != 0.0) {
                $revenueRows[] = [
                    'account_code' => $acc->account_code,
                    'account_title' => $acc->account_title,
                    'amount' => $amount,
                ];
                $totalRevenue += $amount;
            }
        }

        if ($includePaidParties) {
            $partyAccounts = Account::query()
                ->where('is_header', false)
                ->where('account_code', 'like', '1.1.3.%')
                ->where('account_code', '!=', '1.1.3.18')
                ->orderBy('account_code')
                ->get();

            foreach ($partyAccounts as $acc) {
                $row = $ledgerSums->get($acc->id);
                $cr = (float) ($row->total_cr ?? 0.0);
                if ($cr > 0.0) {
                    $revenueRows[] = [
                        'account_code' => $acc->account_code,
                        'account_title' => $acc->account_title.' (Party Collection)',
                        'amount' => round($cr, 2),
                    ];
                    $totalRevenue += round($cr, 2);
                }
            }
        }

        $mainExpAccounts = Account::query()
            ->where('is_header', false)
            ->where('account_code', 'like', '4.1.1.%')
            ->where('account_code', 'not like', '4.2.%')
            ->orderBy('position')
            ->orderBy('account_code')
            ->get();

        $mainExpenseRows = [];
        $totalMainExpenses = 0.0;
        foreach ($mainExpAccounts as $acc) {
            $row = $ledgerSums->get($acc->id);
            $dr = (float) ($row->total_dr ?? 0.0);
            $cr = (float) ($row->total_cr ?? 0.0);
            $amount = round($dr - $cr, 2);
            if ($amount != 0.0) {
                $mainExpenseRows[] = [
                    'account_code' => $acc->account_code,
                    'account_title' => $acc->account_title,
                    'amount' => $amount,
                ];
                $totalMainExpenses += $amount;
            }
        }

        $otherExpAccounts = Account::query()
            ->where('is_header', false)
            ->where('account_code', 'like', '4.1.2.%')
            ->where('account_code', 'not like', '4.2.%')
            ->orderBy('position')
            ->orderBy('account_code')
            ->get();

        $otherExpenseRows = [];
        $totalOtherExpenses = 0.0;
        foreach ($otherExpAccounts as $acc) {
            $row = $ledgerSums->get($acc->id);
            $dr = (float) ($row->total_dr ?? 0.0);
            $cr = (float) ($row->total_cr ?? 0.0);
            $amount = round($dr - $cr, 2);
            if ($amount != 0.0) {
                $otherExpenseRows[] = [
                    'account_code' => $acc->account_code,
                    'account_title' => $acc->account_title,
                    'amount' => $amount,
                ];
                $totalOtherExpenses += $amount;
            }
        }

        $totalExpenses = round($totalMainExpenses + $totalOtherExpenses, 2);
        $netProfit = round($totalRevenue - $totalExpenses, 2);

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'include_paid_parties' => $includePaidParties,
            'revenue_rows' => $revenueRows,
            'main_expense_rows' => $mainExpenseRows,
            'other_expense_rows' => $otherExpenseRows,
            'total_revenue' => round($totalRevenue, 2),
            'total_main_expenses' => round($totalMainExpenses, 2),
            'total_other_expenses' => round($totalOtherExpenses, 2),
            'total_expenses' => $totalExpenses,
            'net_profit' => $netProfit,
            'is_profit' => $netProfit >= 0,
        ];
    }

    /**
     * Simple Trial Balance (as-of date) across all 4 COA levels.
     *
     * @return array<string, mixed>
     */
    public function trialBalanceSimple(string $asOfDate, bool $includeZero = false): array
    {
        $accounts = Account::query()
            ->orderBy('position')
            ->orderBy('account_code')
            ->get();

        $ledgerSums = LedgerEntry::query()
            ->where('transaction_date', '<=', $asOfDate)
            ->selectRaw('account_id, COALESCE(SUM(debit_amount), 0) as total_dr, COALESCE(SUM(credit_amount), 0) as total_cr')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $childrenByParent = $accounts->groupBy('parent_id');
        $rows = [];
        $grandDr = 0.0;
        $grandCr = 0.0;

        $computeNode = function (Account $acc) use (&$computeNode, $childrenByParent, $ledgerSums): array {
            $children = $childrenByParent->get($acc->id, collect());

            if ($children->isEmpty() || ! $acc->is_header) {
                $sum = $ledgerSums->get($acc->id);
                $dr = (float) ($sum->total_dr ?? 0.0);
                $cr = (float) ($sum->total_cr ?? 0.0);
                $net = round($dr - $cr, 2);

                return [
                    'closing_dr' => $net > 0 ? $net : 0.0,
                    'closing_cr' => $net < 0 ? abs($net) : 0.0,
                    'children_data' => [],
                ];
            }

            $closingDr = 0.0;
            $closingCr = 0.0;
            $childrenData = [];
            foreach ($children as $child) {
                $res = $computeNode($child);
                $closingDr += $res['closing_dr'];
                $closingCr += $res['closing_cr'];
                $childrenData[$child->id] = $res;
            }

            return [
                'closing_dr' => round($closingDr, 2),
                'closing_cr' => round($closingCr, 2),
                'children_data' => $childrenData,
            ];
        };

        $flatten = function (Collection $nodes, array $nodeResults) use (&$flatten, &$rows, &$grandDr, &$grandCr, $childrenByParent, $includeZero): void {
            foreach ($nodes as $acc) {
                $res = $nodeResults[$acc->id] ?? ['closing_dr' => 0.0, 'closing_cr' => 0.0, 'children_data' => []];
                $isZero = $res['closing_dr'] == 0.0 && $res['closing_cr'] == 0.0;

                if ($includeZero || ! $isZero) {
                    $rows[] = [
                        'id' => $acc->id,
                        'account_code' => $acc->account_code,
                        'account_title' => $acc->account_title,
                        'level' => $acc->level,
                        'is_header' => $acc->is_header,
                        'account_type' => $acc->account_type,
                        'closing_dr' => $res['closing_dr'],
                        'closing_cr' => $res['closing_cr'],
                    ];
                }

                $children = $childrenByParent->get($acc->id, collect());
                if ($children->isEmpty() || ! $acc->is_header) {
                    $grandDr += $res['closing_dr'];
                    $grandCr += $res['closing_cr'];
                } else {
                    $flatten($children, $res['children_data']);
                }
            }
        };

        $roots = $childrenByParent->get(null, collect());
        $rootResults = [];
        foreach ($roots as $root) {
            $rootResults[$root->id] = $computeNode($root);
        }
        $flatten($roots, $rootResults);

        $grandDr = round($grandDr, 2);
        $grandCr = round($grandCr, 2);
        $diff = round($grandDr - $grandCr, 2);

        return [
            'as_of_date' => $asOfDate,
            'include_zero' => $includeZero,
            'rows' => $rows,
            'total_dr' => $grandDr,
            'total_cr' => $grandCr,
            'diff' => $diff,
            'is_balanced' => abs($diff) < 0.01,
        ];
    }

    /**
     * Comparative Trial Balance (Opening, Period, Closing DR/CR) across 4 COA levels.
     *
     * @return array<string, mixed>
     */
    public function trialBalanceComparative(string $fromDate, string $toDate, bool $includeZero = false): array
    {
        $accounts = Account::query()
            ->orderBy('position')
            ->orderBy('account_code')
            ->get();

        $openingSums = LedgerEntry::query()
            ->where('transaction_date', '<', $fromDate)
            ->selectRaw('account_id, COALESCE(SUM(debit_amount), 0) as total_dr, COALESCE(SUM(credit_amount), 0) as total_cr')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $periodSums = LedgerEntry::query()
            ->whereBetween('transaction_date', [$fromDate, $toDate])
            ->selectRaw('account_id, COALESCE(SUM(debit_amount), 0) as total_dr, COALESCE(SUM(credit_amount), 0) as total_cr')
            ->groupBy('account_id')
            ->get()
            ->keyBy('account_id');

        $childrenByParent = $accounts->groupBy('parent_id');
        $rows = [];
        $totals = [
            'opening_dr' => 0.0,
            'opening_cr' => 0.0,
            'period_dr' => 0.0,
            'period_cr' => 0.0,
            'closing_dr' => 0.0,
            'closing_cr' => 0.0,
        ];

        $computeNode = function (Account $acc) use (&$computeNode, $childrenByParent, $openingSums, $periodSums): array {
            $children = $childrenByParent->get($acc->id, collect());

            if ($children->isEmpty() || ! $acc->is_header) {
                $op = $openingSums->get($acc->id);
                $opNet = round((float) ($op->total_dr ?? 0.0) - (float) ($op->total_cr ?? 0.0), 2);
                $openingDr = $opNet > 0 ? $opNet : 0.0;
                $openingCr = $opNet < 0 ? abs($opNet) : 0.0;

                $pd = $periodSums->get($acc->id);
                $periodDr = round((float) ($pd->total_dr ?? 0.0), 2);
                $periodCr = round((float) ($pd->total_cr ?? 0.0), 2);

                $clNet = round(($openingDr - $openingCr) + ($periodDr - $periodCr), 2);
                $closingDr = $clNet > 0 ? $clNet : 0.0;
                $closingCr = $clNet < 0 ? abs($clNet) : 0.0;

                return [
                    'opening_dr' => $openingDr,
                    'opening_cr' => $openingCr,
                    'period_dr' => $periodDr,
                    'period_cr' => $periodCr,
                    'closing_dr' => $closingDr,
                    'closing_cr' => $closingCr,
                    'children_data' => [],
                ];
            }

            $agg = [
                'opening_dr' => 0.0,
                'opening_cr' => 0.0,
                'period_dr' => 0.0,
                'period_cr' => 0.0,
                'closing_dr' => 0.0,
                'closing_cr' => 0.0,
                'children_data' => [],
            ];

            foreach ($children as $child) {
                $res = $computeNode($child);
                $agg['opening_dr'] += $res['opening_dr'];
                $agg['opening_cr'] += $res['opening_cr'];
                $agg['period_dr'] += $res['period_dr'];
                $agg['period_cr'] += $res['period_cr'];
                $agg['closing_dr'] += $res['closing_dr'];
                $agg['closing_cr'] += $res['closing_cr'];
                $agg['children_data'][$child->id] = $res;
            }

            foreach (['opening_dr', 'opening_cr', 'period_dr', 'period_cr', 'closing_dr', 'closing_cr'] as $k) {
                $agg[$k] = round($agg[$k], 2);
            }

            return $agg;
        };

        $flatten = function (Collection $nodes, array $nodeResults) use (&$flatten, &$rows, &$totals, $childrenByParent, $includeZero): void {
            foreach ($nodes as $acc) {
                $res = $nodeResults[$acc->id];
                $isZero = $res['opening_dr'] == 0.0
                    && $res['opening_cr'] == 0.0
                    && $res['period_dr'] == 0.0
                    && $res['period_cr'] == 0.0
                    && $res['closing_dr'] == 0.0
                    && $res['closing_cr'] == 0.0;

                if ($includeZero || ! $isZero) {
                    $rows[] = [
                        'id' => $acc->id,
                        'account_code' => $acc->account_code,
                        'account_title' => $acc->account_title,
                        'level' => $acc->level,
                        'is_header' => $acc->is_header,
                        'opening_dr' => $res['opening_dr'],
                        'opening_cr' => $res['opening_cr'],
                        'period_dr' => $res['period_dr'],
                        'period_cr' => $res['period_cr'],
                        'closing_dr' => $res['closing_dr'],
                        'closing_cr' => $res['closing_cr'],
                    ];
                }

                $children = $childrenByParent->get($acc->id, collect());
                if ($children->isEmpty() || ! $acc->is_header) {
                    foreach (['opening_dr', 'opening_cr', 'period_dr', 'period_cr', 'closing_dr', 'closing_cr'] as $k) {
                        $totals[$k] += $res[$k];
                    }
                } else {
                    $flatten($children, $res['children_data']);
                }
            }
        };

        $roots = $childrenByParent->get(null, collect());
        $rootResults = [];
        foreach ($roots as $root) {
            $rootResults[$root->id] = $computeNode($root);
        }
        $flatten($roots, $rootResults);

        foreach ($totals as $k => $v) {
            $totals[$k] = round($v, 2);
        }

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'include_zero' => $includeZero,
            'rows' => $rows,
            'totals' => $totals,
        ];
    }

    /**
     * Daily Bilties Report.
     *
     * @param  array<string, mixed>  $filters
     * @return array{items: LengthAwarePaginator|Collection, summary: array<string, float|int>}
     */
    public function dailyBilties(array $filters, bool $paginate = true): array
    {
        $query = Bilty::query()
            ->with(['city', 'forwardedCity', 'sender', 'receiver', 'account', 'challan'])
            ->orderByDesc('bilty_date')
            ->orderByDesc('id');

        if (empty($filters['include_cancelled'])) {
            $query->where('is_cancelled', false);
        }

        $this->applyBiltyFilters($query, $filters);

        $summary = $this->summarizeBilties(clone $query);
        $items = $paginate ? $query->paginate(100)->withQueryString() : $query->get();

        return ['items' => $items, 'summary' => $summary];
    }

    /**
     * Pending (Unchallaned) Bilties Report, plus grouped city summary.
     *
     * @param  array<string, mixed>  $filters
     * @return array{items: LengthAwarePaginator|Collection, city_summary: Collection, summary: array<string, float|int>}
     */
    public function pendingBilties(array $filters, bool $paginate = true): array
    {
        $query = Bilty::query()
            ->with(['city', 'sender', 'receiver', 'account'])
            ->whereNull('challan_id')
            ->where('is_cancelled', false)
            ->orderBy('city_id')
            ->orderByDesc('bilty_date');

        $this->applyBiltyFilters($query, $filters);

        $summary = $this->summarizeBilties(clone $query);

        $citySummary = (clone $query)
            ->reorder()
            ->join('cities', 'bilties.city_id', '=', 'cities.id')
            ->selectRaw('cities.id as city_id, cities.city_name, COUNT(bilties.id) as bilties_count, COALESCE(SUM(bilties.sub_total), 0) as total_sub_total, COALESCE(SUM(bilties.paid), 0) as total_paid, COALESCE(SUM(bilties.sub_total - bilties.discount - bilties.paid), 0) as total_due')
            ->groupBy('cities.id', 'cities.city_name')
            ->orderBy('cities.city_name')
            ->get();

        $items = $paginate ? $query->paginate(100)->withQueryString() : $query->get();

        return [
            'items' => $items,
            'city_summary' => $citySummary,
            'summary' => $summary,
        ];
    }

    /**
     * Cashbook or Petty Cash Ledger Report.
     *
     * @param  array<string, mixed>  $filters
     * @return array{items: LengthAwarePaginator|Collection, accounts: Collection, summary: array<string, float>}
     */
    public function cashLedgerReport(string $mode, array $filters, bool $paginate = true): array
    {
        $column = $mode === 'pettycash' ? 'petty_cash_account_id' : 'cash_account_id';
        $fallbackCode = $mode === 'pettycash' ? '1.1.1.4' : '1.1.1.1';

        $accountIds = Branch::query()
            ->whereNotNull($column)
            ->pluck($column)
            ->filter()
            ->unique()
            ->values();

        if ($accountIds->isEmpty()) {
            $accountIds = Account::query()->where('account_code', $fallbackCode)->pluck('id');
        }

        $accounts = Account::query()->whereIn('id', $accountIds)->orderBy('account_code')->get();

        $selectedIds = ! empty($filters['account_id']) && $accountIds->contains((int) $filters['account_id'])
            ? collect([(int) $filters['account_id']])
            : $accountIds;

        $fromDate = (string) ($filters['from_date'] ?? now()->startOfMonth()->toDateString());
        $toDate = (string) ($filters['to_date'] ?? now()->toDateString());

        $openingBalance = (float) LedgerEntry::query()
            ->whereIn('account_id', $selectedIds)
            ->where('transaction_date', '<', $fromDate)
            ->sum(DB::raw('debit_amount - credit_amount'));

        $query = LedgerEntry::query()
            ->with(['account', 'voucher'])
            ->whereIn('account_id', $selectedIds)
            ->whereBetween('transaction_date', [$fromDate, $toDate])
            ->orderBy('transaction_date')
            ->orderBy('id');

        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('description', 'like', $term)
                    ->orWhereHas('voucher', fn (Builder $vq) => $vq->where('voucher_no', 'like', $term));
            });
        }

        $periodDebit = (float) (clone $query)->sum('debit_amount');
        $periodCredit = (float) (clone $query)->sum('credit_amount');
        $closingBalance = round($openingBalance + $periodDebit - $periodCredit, 2);

        $items = $paginate ? $query->paginate(100)->withQueryString() : $query->get();

        return [
            'items' => $items,
            'accounts' => $accounts,
            'summary' => [
                'opening_balance' => round($openingBalance, 2),
                'period_debit' => round($periodDebit, 2),
                'period_credit' => round($periodCredit, 2),
                'closing_balance' => $closingBalance,
            ],
        ];
    }

    /**
     * Challans Report (for printable Challans report view).
     *
     * @param  array<string, mixed>  $filters
     * @return array{items: Collection, summary: array<string, float|int>}
     */
    public function challansReport(array $filters): array
    {
        $query = Challan::query()
            ->with(['vehicle', 'bilties'])
            ->orderByDesc('challan_date')
            ->orderByDesc('id');

        if (! empty($filters['from_date'])) {
            $query->where('challan_date', '>=', Carbon::parse((string) $filters['from_date'])->startOfDay());
        }
        if (! empty($filters['to_date'])) {
            $query->where('challan_date', '<=', Carbon::parse((string) $filters['to_date'])->endOfDay());
        }
        if (! empty($filters['status'])) {
            $query->where('status', (string) $filters['status']);
        }

        $items = $query->get();

        return [
            'items' => $items,
            'summary' => [
                'count' => $items->count(),
                'delivery_amount' => round((float) $items->sum('delivery_amount'), 2),
                'challan_amount' => round((float) $items->sum('challan_amount'), 2),
            ],
        ];
    }

    /**
     * Vouchers Report (for printable Vouchers report view).
     *
     * @param  array<string, mixed>  $filters
     * @return array{items: Collection, summary: array<string, float|int>}
     */
    public function vouchersReport(array $filters): array
    {
        $query = Voucher::query()
            ->with(['entries.account', 'bankAccount'])
            ->orderByDesc('voucher_date')
            ->orderByDesc('id');

        if (! empty($filters['from_date'])) {
            $query->where('voucher_date', '>=', (string) $filters['from_date']);
        }
        if (! empty($filters['to_date'])) {
            $query->where('voucher_date', '<=', (string) $filters['to_date']);
        }
        if (! empty($filters['voucher_type'])) {
            $query->where('voucher_type', (string) $filters['voucher_type']);
        }

        $items = $query->get();

        return [
            'items' => $items,
            'summary' => [
                'count' => $items->count(),
                'total_debit' => round((float) $items->sum('total_debit'), 2),
                'total_credit' => round((float) $items->sum('total_credit'), 2),
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function applyBiltyFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['from_date'])) {
            $query->where('bilty_date', '>=', Carbon::parse((string) $filters['from_date'])->startOfDay());
        }
        if (! empty($filters['to_date'])) {
            $query->where('bilty_date', '<=', Carbon::parse((string) $filters['to_date'])->endOfDay());
        }
        if (! empty($filters['city_id'])) {
            $query->where('city_id', (int) $filters['city_id']);
        }
        if (! empty($filters['bilty_status'])) {
            $query->where('bilty_status', (string) $filters['bilty_status']);
        }
        if (! empty($filters['bilty_type'])) {
            $query->where('bilty_type', (string) $filters['bilty_type']);
        }
        if (! empty($filters['search'])) {
            $term = '%'.trim((string) $filters['search']).'%';
            $query->where(function (Builder $q) use ($term): void {
                $q->where('bilty_no', 'like', $term)
                    ->orWhere('dc_mark', 'like', $term)
                    ->orWhereHas('sender', fn (Builder $sq) => $sq->where('name', 'like', $term))
                    ->orWhereHas('receiver', fn (Builder $rq) => $rq->where('name', 'like', $term))
                    ->orWhereHas('account', fn (Builder $aq) => $aq->where('account_title', 'like', $term));
            });
        }
    }

    /**
     * @return array<string, float|int>
     */
    private function summarizeBilties(Builder $query): array
    {
        $row = $query->reorder()
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(sub_total), 0) as sub_total, COALESCE(SUM(discount), 0) as discount, COALESCE(SUM(paid), 0) as paid, COALESCE(SUM(sub_total - discount - paid), 0) as due')
            ->first();

        return [
            'count' => (int) ($row->cnt ?? 0),
            'sub_total' => round((float) ($row->sub_total ?? 0.0), 2),
            'discount' => round((float) ($row->discount ?? 0.0), 2),
            'paid' => round((float) ($row->paid ?? 0.0), 2),
            'due' => round((float) ($row->due ?? 0.0), 2),
        ];
    }
}
