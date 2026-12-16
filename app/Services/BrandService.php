<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use App\Support\Upload;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

final class BrandService
{
    private const CACHE_KEY = 'brand_settings_cache_v2';

    /**
     * @return array<string, mixed>
     */
    public function get(): array
    {
        return Cache::remember(self::CACHE_KEY, 3600, function (): array {
            $rows = [];
            $version = time();

            if (Schema::hasTable('settings')) {
                $records = Setting::query()->get();
                foreach ($records as $record) {
                    $rows[$record->key] = $record->value;
                    if ($record->updated_at && $record->updated_at->timestamp > $version) {
                        $version = $record->updated_at->timestamp;
                    }
                }
                if ($records->isNotEmpty()) {
                    $version = $records->max('updated_at')?->timestamp ?? $version;
                }
            }

            $phones = json_decode((string) ($rows['phones'] ?? '[]'), true);
            if (! is_array($phones)) {
                $phones = [];
            }

            $accent = (string) ($rows['default_accent'] ?? '#3B82F6');
            if (! preg_match('/^#[0-9a-fA-F]{6}$/', $accent)) {
                $accent = '#3B82F6';
            }

            $logoPath = $rows['logo'] ?? null;
            $faviconPath = $rows['favicon'] ?? null;

            return [
                'name' => (string) ($rows['brand_name'] ?? 'Demo Booking'),
                'full_name' => (string) ($rows['full_name'] ?? 'Demo Booking'),
                'short_name' => (string) ($rows['short_name'] ?? 'DB'),
                'tagline' => (string) ($rows['tagline'] ?? 'Goods Transport Company'),
                'phones' => array_values(array_filter(array_map('strval', $phones))),
                'email' => (string) ($rows['email'] ?? 'info@demobooking.com'),
                'address' => (string) ($rows['address'] ?? 'Bahawalpur Road, Hussain Agahi, Multan'),
                'default_accent' => $accent,
                'logo' => $logoPath ? Upload::url((string) $logoPath, $version) : null,
                'favicon' => $faviconPath ? Upload::url((string) $faviconPath, $version) : null,
                'credit_text' => 'Upsol Technologies',
                'credit_url' => 'https://upsoltech.com',
                'print_bilty_margin_top' => (string) ($rows['print_bilty_margin_top'] ?? '58mm'),
                'print_challan_margin_top' => (string) ($rows['print_challan_margin_top'] ?? '1.4in'),
                'print_dispatch_margin_top' => (string) ($rows['print_dispatch_margin_top'] ?? '1.4in'),
                'print_voucher_margin_top' => (string) ($rows['print_voucher_margin_top'] ?? '1.5in'),
                'version' => $version,
            ];
        });
    }

    public function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
