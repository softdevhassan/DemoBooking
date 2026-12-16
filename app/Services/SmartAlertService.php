<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AlertRead;
use App\Models\Backup;
use App\Models\Bilty;
use App\Models\Challan;
use App\Models\TruckDispatch;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

final class SmartAlertService
{
    /**
     * @return array{unread_count: int, alerts: array<int, array<string, mixed>>}
     */
    public function forUser(?User $user): array
    {
        if (! $user) {
            return ['unread_count' => 0, 'alerts' => []];
        }

        $readKeys = Schema::hasTable('alert_reads')
            ? AlertRead::query()->where('user_id', $user->id)->pluck('alert_key')->all()
            : [];

        $alerts = [];

        if ($user->must_change_password) {
            $alerts[] = [
                'key' => 'security.default_password',
                'type' => 'warning',
                'icon' => 'ri-lock-password-line',
                'title' => 'Change default password',
                'message' => 'Update your account password in Profile for security.',
                'url' => route('profile.edit'),
                'read' => in_array('security.default_password', $readKeys, true),
            ];
        }

        if ($user->hasRouteAccess('backups') && Schema::hasTable('backups')) {
            $recentBackup = Backup::query()
                ->where('created_at', '>=', now()->subDays(7))
                ->exists();
            if (! $recentBackup) {
                $alerts[] = [
                    'key' => 'system.backup_due',
                    'type' => 'info',
                    'icon' => 'ri-database-2-line',
                    'title' => 'Backup recommended',
                    'message' => 'No backup recorded in the last 7 days.',
                    'url' => route('backups.index'),
                    'read' => in_array('system.backup_due', $readKeys, true),
                ];
            }
        }

        if ($user->hasRouteAccess('bilties') && Schema::hasTable('bilties')) {
            $pendingCount = Bilty::query()
                ->whereNull('challan_id')
                ->where('is_cancelled', false)
                ->where('bilty_date', '<=', now()->subDay())
                ->count();
            if ($pendingCount > 0) {
                $alerts[] = [
                    'key' => 'ops.pending_bilties.'.$pendingCount,
                    'type' => 'warning',
                    'icon' => 'ri-time-line',
                    'title' => 'Pending bilties',
                    'message' => $pendingCount.' unchallaned bilties older than 24 hours.',
                    'url' => route('reports.pending-bilties'),
                    'read' => in_array('ops.pending_bilties.'.$pendingCount, $readKeys, true),
                ];
            }
        }

        if ($user->hasRouteAccess('challans') && Schema::hasTable('challans')) {
            $incompleteCount = Challan::query()->where('status', 'INCOMPLETE')->count();
            if ($incompleteCount > 0) {
                $alerts[] = [
                    'key' => 'ops.incomplete_challans.'.$incompleteCount,
                    'type' => 'info',
                    'icon' => 'ri-file-transfer-line',
                    'title' => 'Incomplete challans',
                    'message' => $incompleteCount.' challan(s) still awaiting completion.',
                    'url' => route('challans.index'),
                    'read' => in_array('ops.incomplete_challans.'.$incompleteCount, $readKeys, true),
                ];
            }
        }

        if ($user->hasRouteAccess('dispatches') && Schema::hasTable('truck_dispatch')) {
            $draftDispatches = TruckDispatch::query()->whereIn('status', ['DRAFT', 'PENDING'])->count();
            if ($draftDispatches > 0) {
                $alerts[] = [
                    'key' => 'ops.pending_dispatches.'.$draftDispatches,
                    'type' => 'info',
                    'icon' => 'ri-truck-line',
                    'title' => 'Pending dispatches',
                    'message' => $draftDispatches.' truck dispatch(es) not finalized.',
                    'url' => route('dispatches.index'),
                    'read' => in_array('ops.pending_dispatches.'.$draftDispatches, $readKeys, true),
                ];
            }
        }

        $unreadCount = count(array_filter($alerts, static fn (array $a): bool => ! $a['read']));

        return [
            'unread_count' => $unreadCount,
            'alerts' => $alerts,
        ];
    }

    public function markRead(User $user, string $alertKey): void
    {
        AlertRead::query()->updateOrCreate(
            ['user_id' => $user->id, 'alert_key' => $alertKey],
            ['read_at' => now()]
        );
    }

    public function markAllRead(User $user): void
    {
        $current = $this->forUser($user);
        foreach ($current['alerts'] as $alert) {
            $this->markRead($user, (string) $alert['key']);
        }
    }
}
