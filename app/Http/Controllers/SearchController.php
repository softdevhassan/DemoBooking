<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Bilty;
use App\Models\PartyBill;
use App\Models\TruckDispatch;
use App\Models\Voucher;
use App\Services\NavService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class SearchController extends Controller
{
    public function __invoke(Request $request, NavService $navService): JsonResponse
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $needle = mb_strtolower($q);
        $results = [];

        // Layer 1: Modules / Pages
        foreach ($navService->sectionsFor($user) as $section) {
            foreach ($section['items'] as $item) {
                if ($needle === '' || str_contains(mb_strtolower($item['name']), $needle) || str_contains(mb_strtolower($section['group']), $needle)) {
                    $results[] = [
                        'layer' => 'Page',
                        'title' => $item['name'],
                        'subtitle' => $section['group'],
                        'icon' => $item['icon'],
                        'url' => $item['url'],
                    ];
                }
            }
        }

        // Layer 2: Page Sections (#section-id deep links)
        $sections = [
            ['slug' => 'profile', 'title' => 'Account Details', 'subtitle' => 'Profile', 'url' => route('profile.edit').'#account-details', 'icon' => 'ri-user-settings-line'],
            ['slug' => 'profile', 'title' => 'Change Password', 'subtitle' => 'Profile', 'url' => route('profile.edit').'#change-password', 'icon' => 'ri-lock-password-line'],
            ['slug' => 'profile', 'title' => 'Theme & Accent Appearance', 'subtitle' => 'Profile', 'url' => route('profile.edit').'#appearance', 'icon' => 'ri-palette-line'],
            ['slug' => 'settings', 'title' => 'Company Identity & Logo', 'subtitle' => 'Settings', 'url' => route('settings.index').'#company-identity', 'icon' => 'ri-building-line'],
            ['slug' => 'settings', 'title' => 'Print Margins Calibration', 'subtitle' => 'Settings', 'url' => route('settings.index').'#print-margins', 'icon' => 'ri-printer-line'],
        ];
        foreach ($sections as $sec) {
            $allowed = $sec['slug'] === 'profile' || ($user && $user->hasRouteAccess($sec['slug']));
            if ($allowed && ($needle === '' || str_contains(mb_strtolower($sec['title']), $needle) || str_contains(mb_strtolower($sec['subtitle']), $needle))) {
                $results[] = [
                    'layer' => 'Section',
                    'title' => $sec['title'],
                    'subtitle' => $sec['subtitle'],
                    'icon' => $sec['icon'],
                    'url' => $sec['url'],
                ];
            }
        }

        // Layer 3: Database Records (when query >= 2 chars)
        if (mb_strlen($q) >= 2 && $user) {
            if ($user->hasRouteAccess('bilties')) {
                Bilty::query()
                    ->with(['sender', 'receiver', 'city'])
                    ->where(function ($query) use ($q): void {
                        $query->where('bilty_no', 'like', "%{$q}%")
                            ->orWhereHas('sender', fn ($s) => $s->where('name', 'like', "%{$q}%"))
                            ->orWhereHas('receiver', fn ($r) => $r->where('name', 'like', "%{$q}%"));
                    })
                    ->latest('id')
                    ->limit(5)
                    ->get()
                    ->each(function (Bilty $b) use (&$results): void {
                        $results[] = [
                            'layer' => 'Bilty',
                            'title' => $b->bilty_no.' — '.($b->city?->city_name ?? ''),
                            'subtitle' => ($b->sender?->name ?? '').' to '.($b->receiver?->name ?? ''),
                            'icon' => 'ri-truck-line',
                            'url' => route('bilties.show', $b->id),
                        ];
                    });
            }

            if ($user->hasRouteAccess('vouchers')) {
                Voucher::query()
                    ->where('voucher_no', 'like', "%{$q}%")
                    ->orWhere('narration', 'like', "%{$q}%")
                    ->latest('id')
                    ->limit(4)
                    ->get()
                    ->each(function (Voucher $v) use (&$results): void {
                        $results[] = [
                            'layer' => 'Voucher',
                            'title' => $v->voucher_no.' ('.$v->voucher_type.')',
                            'subtitle' => (string) ($v->narration ?: $v->voucher_date->format('d M Y')),
                            'icon' => 'ri-file-list-3-line',
                            'url' => route('vouchers.show', $v->id),
                        ];
                    });
            }

            if ($user->hasRouteAccess('accounts')) {
                Account::query()
                    ->where('account_title', 'like', "%{$q}%")
                    ->orWhere('account_code', 'like', "%{$q}%")
                    ->limit(4)
                    ->get()
                    ->each(function (Account $a) use (&$results): void {
                        $results[] = [
                            'layer' => 'Account',
                            'title' => $a->account_code.' — '.$a->account_title,
                            'subtitle' => $a->account_type,
                            'icon' => 'ri-folder-user-line',
                            'url' => route('ledger.index', ['account_id' => $a->id]),
                        ];
                    });
            }

            if ($user->hasRouteAccess('party-bills')) {
                PartyBill::query()
                    ->with('party')
                    ->where('bill_no', 'like', "%{$q}%")
                    ->latest('id')
                    ->limit(3)
                    ->get()
                    ->each(function (PartyBill $pb) use (&$results): void {
                        $results[] = [
                            'layer' => 'Party Bill',
                            'title' => $pb->bill_no,
                            'subtitle' => $pb->party?->account_title ?? '',
                            'icon' => 'ri-bill-line',
                            'url' => route('party-bills.index', ['search' => $pb->bill_no]),
                        ];
                    });
            }

            if ($user->hasRouteAccess('dispatches')) {
                TruckDispatch::query()
                    ->with('vehicle')
                    ->whereHas('vehicle', fn ($v) => $v->where('vehicle_number', 'like', "%{$q}%"))
                    ->latest('id')
                    ->limit(3)
                    ->get()
                    ->each(function (TruckDispatch $d) use (&$results): void {
                        $results[] = [
                            'layer' => 'Dispatch',
                            'title' => 'Dispatch #'.$d->id.' — '.($d->vehicle?->vehicle_number ?? ''),
                            'subtitle' => $d->status,
                            'icon' => 'ri-truck-line',
                            'url' => route('dispatches.edit', $d->id),
                        ];
                    });
            }

        }

        return response()->json(['results' => array_slice($results, 0, 20)]);
    }
}
