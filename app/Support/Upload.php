<?php

declare(strict_types=1);

namespace App\Support;

final class Upload
{
    public static function url(?string $path, string|int|null $version = null): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $clean = ltrim(str_replace('\\', '/', $path), '/');
        $url = asset('uploads/'.$clean);

        if ($version !== null && $version !== '') {
            $url .= '?v='.urlencode((string) $version);
        }

        return $url;
    }
}
