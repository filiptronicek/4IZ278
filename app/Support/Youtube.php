<?php

namespace App\Support;

class Youtube
{
    public static function extractVideoId(?string $url): ?string
    {
        if (! is_string($url) || trim($url) === '') {
            return null;
        }

        $parts = parse_url(trim($url));

        if ($parts === false || ! isset($parts['host'])) {
            return null;
        }

        $host = strtolower($parts['host']);
        $path = trim($parts['path'] ?? '', '/');
        parse_str($parts['query'] ?? '', $query);

        if (str_contains($host, 'youtu.be')) {
            return self::sanitizeVideoId($path);
        }

        if (
            str_contains($host, 'youtube.com') ||
            str_contains($host, 'youtube-nocookie.com')
        ) {
            if (isset($query['v'])) {
                return self::sanitizeVideoId($query['v']);
            }

            $segments = $path === '' ? [] : explode('/', $path);

            if (in_array($segments[0] ?? '', ['embed', 'shorts', 'live', 'v'], true)) {
                return self::sanitizeVideoId($segments[1] ?? null);
            }
        }

        return null;
    }

    public static function isValidUrl(?string $url): bool
    {
        return self::extractVideoId($url) !== null;
    }

    public static function embedUrl(string $videoId): string
    {
        return "https://www.youtube.com/embed/{$videoId}?enablejsapi=1&origin=".urlencode(config('app.url'));
    }

    public static function thumbnailUrl(string $videoId): string
    {
        return "https://img.youtube.com/vi/{$videoId}/hqdefault.jpg";
    }

    private static function sanitizeVideoId(?string $videoId): ?string
    {
        if (! is_string($videoId)) {
            return null;
        }

        if (preg_match('/([A-Za-z0-9_-]{11})/', $videoId, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }
}
