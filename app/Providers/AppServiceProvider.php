<?php

declare(strict_types=1);

namespace App\Providers;

use App\Services\BrandService;
use App\Services\NavService;
use App\Services\SmartAlertService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('*', function (\Illuminate\View\View $view): void {
            $brand = app(BrandService::class)->get();
            $user = Auth::user();
            $userKey = $user ? (string) $user->id : 'guest';

            $mode = 'light';
            $accent = $brand['default_accent'];

            $rawCookie = request()->cookie('demobooking_appearance');
            if (is_string($rawCookie) && $rawCookie !== '') {
                $decoded = json_decode($rawCookie, true);
                if (is_array($decoded) && isset($decoded[$userKey]) && is_array($decoded[$userKey])) {
                    $entry = $decoded[$userKey];
                    if (isset($entry['mode']) && in_array($entry['mode'], ['system', 'light', 'dark'], true)) {
                        $mode = $entry['mode'];
                    }
                    if (isset($entry['accent']) && is_string($entry['accent']) && preg_match('/^#[0-9a-fA-F]{6}$/', $entry['accent'])) {
                        $accent = $entry['accent'];
                    }
                }
            }

            $view->with('brand', $brand);
            $view->with('appearance', [
                'mode' => $mode,
                'accent' => $accent,
                'userKey' => $userKey,
            ]);

            if ($user) {
                $view->with('navSections', app(NavService::class)->sectionsFor($user));
                $view->with('smartAlerts', app(SmartAlertService::class)->forUser($user));
            } else {
                $view->with('navSections', []);
                $view->with('smartAlerts', ['unread_count' => 0, 'alerts' => []]);
            }
        });
    }
}
