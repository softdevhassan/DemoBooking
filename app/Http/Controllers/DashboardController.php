<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'preset' => ['nullable', 'in:today,7d,14d,custom'],
            'day' => ['nullable', 'date'],
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date'],
            'trend_days' => ['nullable', 'integer', 'in:7,14'],
        ]);

        $preset = $validated['preset'] ?? 'today';
        $today = now()->toDateString();
        $activeDay = $validated['day'] ?? $today;

        [$fromDate, $toDate] = match ($preset) {
            'today' => [$today, $today],
            'day' => [$activeDay, $activeDay],
            '7d' => [now()->subDays(6)->toDateString(), $today],
            '14d' => [now()->subDays(13)->toDateString(), $today],
            'custom' => [
                $validated['from_date'] ?? now()->startOfMonth()->toDateString(),
                $validated['to_date'] ?? $today,
            ],
            default => [$today, $today],
        };

        if ($fromDate > $toDate) {
            [$fromDate, $toDate] = [$toDate, $fromDate];
        }

        $trendDays = (int) ($validated['trend_days'] ?? 14);

        $dashboard = $this->reports->getDashboardData(
            $fromDate,
            $toDate,
            $trendDays,
            $request->user()
        );

        $periodStats = [
            'today' => $this->reports->getDashboardData($today, $today, 7, $request->user())['kpis'],
            'week' => $this->reports->getDashboardData(now()->subDays(6)->toDateString(), $today, 7, $request->user())['kpis'],
            'month' => $this->reports->getDashboardData(now()->startOfMonth()->toDateString(), $today, 14, $request->user())['kpis'],
        ];

        return view('dashboard.index', [
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'activeDay' => $activeDay,
            'preset' => $preset,
            'trendDays' => $trendDays,
            'kpis' => $dashboard['kpis'],
            'revenueBarChart' => $dashboard['revenueBarChart'],
            'settlementDoughnutChart' => $dashboard['settlementDoughnutChart'],
            'latestBilties' => $dashboard['latestBilties'],
            'securityNotice' => $dashboard['securityNotice'],
            'periodStats' => $periodStats,
        ]);
    }
}
