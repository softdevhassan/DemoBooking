<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\BrandService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function index(): View
    {
        $raw = Setting::query()->pluck('value', 'key')->toArray();

        $phones = json_decode((string) ($raw['phones'] ?? '[]'), true);
        if (! is_array($phones)) {
            $phones = [];
        }

        return view('settings.index', [
            'settings' => $raw,
            'phones' => array_values(array_filter(array_map('strval', $phones))),
        ]);
    }

    public function update(Request $request, BrandService $brandService): RedirectResponse
    {
        $validated = $request->validate([
            'brand_name' => ['required', 'string', 'max:120'],
            'full_name' => ['required', 'string', 'max:200'],
            'short_name' => ['required', 'string', 'max:30'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'phones' => ['nullable', 'array'],
            'phones.*' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:2048'],
            'favicon' => ['nullable', 'mimes:ico,png,svg,webp,jpg,jpeg', 'max:1024'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ]);

        $scalarKeys = [
            'brand_name',
            'full_name',
            'short_name',
            'tagline',
            'email',
            'address',
        ];

        foreach ($scalarKeys as $key) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => (string) ($validated[$key] ?? '')]
            );
        }

        $phones = array_values(array_filter(
            array_map(
                static fn (mixed $p): string => trim((string) $p),
                $validated['phones'] ?? []
            ),
            static fn (string $p): bool => $p !== ''
        ));

        Setting::query()->updateOrCreate(
            ['key' => 'phones'],
            ['value' => (string) json_encode($phones)]
        );

        $this->handleBrandAsset($request, 'logo', $request->boolean('remove_logo'));
        $this->handleBrandAsset($request, 'favicon', $request->boolean('remove_favicon'));

        $brandService->forget();

        return redirect()
            ->route('settings.index')
            ->with('success', 'System settings updated successfully.');
    }

    private function handleBrandAsset(Request $request, string $key, bool $remove): void
    {
        $existing = Setting::query()->where('key', $key)->value('value');

        if ($remove && is_string($existing) && $existing !== '') {
            $oldPath = public_path('uploads/'.ltrim(str_replace('\\', '/', $existing), '/'));
            if (File::exists($oldPath)) {
                File::delete($oldPath);
            }
            Setting::query()->updateOrCreate(['key' => $key], ['value' => null]);
            $existing = null;
        }

        if ($request->hasFile($key)) {
            $dir = public_path('uploads/brand');
            if (! File::isDirectory($dir)) {
                File::makeDirectory($dir, 0755, true);
            }

            if (is_string($existing) && $existing !== '') {
                $oldPath = public_path('uploads/'.ltrim(str_replace('\\', '/', $existing), '/'));
                if (File::exists($oldPath)) {
                    File::delete($oldPath);
                }
            }

            $file = $request->file($key);
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $filename = $key.'-'.Str::lower(Str::random(8)).'.'.$ext;
            $file->move($dir, $filename);

            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => 'brand/'.$filename]
            );
        }
    }
}
