<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;

final class NavService
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function sectionsFor(?User $user): array
    {
        $path = resource_path('navbar.json');
        if (! File::exists($path)) {
            return [];
        }

        $raw = json_decode(File::get($path), true);
        if (! is_array($raw)) {
            return [];
        }

        $sections = [];
        foreach ($raw as $section) {
            $items = [];
            foreach ($section['items'] ?? [] as $item) {
                $slug = (string) ($item['slug'] ?? '');
                if ($user && ! $user->hasRouteAccess($slug)) {
                    continue;
                }
                $routeName = (string) ($item['route'] ?? '');
                $params = $item['params'] ?? [];
                $url = ($routeName !== '' && Route::has($routeName)) ? route($routeName, $params) : '#';
                $activePatterns = (array) ($item['active'] ?? [$routeName]);

                $isActive = false;
                foreach ($activePatterns as $pattern) {
                    if (request()->routeIs((string) $pattern)) {
                        if (! empty($params)) {
                            $matchesAll = true;
                            foreach ($params as $k => $v) {
                                if ((string) request()->query($k) !== (string) $v) {
                                    $matchesAll = false;
                                    break;
                                }
                            }
                            if ($matchesAll) {
                                $isActive = true;
                                break;
                            }
                        } else {
                            $isActive = true;
                            break;
                        }
                    }
                }

                $items[] = [
                    'name' => (string) ($item['name'] ?? ''),
                    'slug' => $slug,
                    'icon' => (string) ($item['icon'] ?? 'ri-circle-line'),
                    'route' => $routeName,
                    'url' => $url,
                    'active' => $isActive,
                ];
            }

            if ($items !== []) {
                $sections[] = [
                    'group' => (string) ($section['group'] ?? ''),
                    'color' => (string) ($section['color'] ?? 'bg-slate-100 text-slate-700 dark:bg-slate-800/70 dark:text-slate-300'),
                    'items' => $items,
                ];
            }
        }

        return $sections;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function allSlugs(): array
    {
        $path = resource_path('navbar.json');
        if (! File::exists($path)) {
            return [];
        }

        $raw = json_decode(File::get($path), true);
        if (! is_array($raw)) {
            return [];
        }

        return $raw;
    }
}
