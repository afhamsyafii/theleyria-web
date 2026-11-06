<?php

namespace App\Services;

class StoryVideo
{
    public static function parse(?string $url): ?array
    {
        if (! $url) {
            return null;
        }$parts = parse_url($url);
        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        $id = null;
        if (in_array($host, ['youtube.com', 'www.youtube.com', 'youtu.be', 'www.youtube-nocookie.com'], true)) {
            if ($host === 'youtu.be') {
                $id = ltrim($path, '/');
            } elseif ($path === '/watch') {
                parse_str($parts['query'] ?? '', $query);
                $id = $query['v'] ?? null;
            } elseif (preg_match('~^/(?:embed|shorts)/([A-Za-z0-9_-]{11})$~D', $path, $match)) {
                $id = $match[1];
            }
            if (is_string($id) && preg_match('/^[A-Za-z0-9_-]{11}$/D', $id)) {
                return ['provider' => 'YouTube', 'id' => $id, 'url' => 'https://www.youtube.com/watch?v='.$id, 'embed' => 'https://www.youtube-nocookie.com/embed/'.$id];
            }
        }
        if (in_array($host, ['vimeo.com', 'www.vimeo.com', 'player.vimeo.com'], true) && preg_match('~^/(?:video/)?([0-9]{1,12})$~D', $path, $match)) {
            return ['provider' => 'Vimeo', 'id' => $match[1], 'url' => 'https://vimeo.com/'.$match[1], 'embed' => 'https://player.vimeo.com/video/'.$match[1].'?dnt=1'];
        }

        return null;
    }
}
