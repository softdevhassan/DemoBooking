<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\BrandService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

final class BrandController extends Controller
{
    public function favicon(BrandService $brandService): Response
    {
        $brand = $brandService->get();

        foreach (['favicon', 'logo'] as $key) {
            if (! empty($brand[$key])) {
                $path = parse_url((string) $brand[$key], PHP_URL_PATH);
                if (is_string($path)) {
                    $rel = ltrim(preg_replace('#^.*/uploads/#', '', $path) ?? '', '/');
                    $full = public_path('uploads/'.$rel);
                    if (File::exists($full)) {
                        $mime = File::mimeType($full) ?: 'image/png';

                        return response(File::get($full), 200, ['Content-Type' => $mime]);
                    }
                }
            }
        }

        $letter = strtoupper(substr((string) $brand['name'], 0, 1)) ?: 'S';
        $accent = (string) ($brand['default_accent'] ?? '#3B82F6');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64">'
            .'<rect width="64" height="64" rx="14" fill="'.e($accent).'"/>'
            .'<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="sans-serif" font-size="34" font-weight="700">'.e($letter).'</text>'
            .'</svg>';

        return response($svg, 200, ['Content-Type' => 'image/svg+xml']);
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow: /\n", 200, ['Content-Type' => 'text/plain']);
    }
}
