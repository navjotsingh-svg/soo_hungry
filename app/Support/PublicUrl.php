<?php

declare(strict_types=1);

namespace App\Support;

final class PublicUrl
{
    public static function base(): string
    {
        $url = trim((string) config('app.public_url', ''));
        if ($url === '') {
            $url = (string) config('app.url', 'https://www.soohungry.com');
        }

        return rtrim($url, '/');
    }

    public static function to(string $path = ''): string
    {
        $path = trim($path, '/');

        return $path === '' ? self::base() : self::base().'/'.$path;
    }
}
