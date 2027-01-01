<?php

namespace App\Support;

class VideoEmbed
{
    /** Convierte el enlace público de YouTube, Vimeo o Google Drive en su reproductor incrustado. */
    public static function url(?string $url): ?string
    {
        $parts = parse_url((string) $url);
        $host = preg_replace('/^(www|m)\./', '', strtolower($parts['host'] ?? ''));
        $path = trim($parts['path'] ?? '', '/');
        parse_str($parts['query'] ?? '', $query);

        if (in_array($host, ['youtube.com', 'youtube-nocookie.com', 'youtu.be'], true)) {
            $id = match (true) {
                $host === 'youtu.be' => $path,
                isset($query['v']) && is_string($query['v']) => $query['v'],
                default => preg_replace('#^(embed|shorts|live)/#', '', $path),
            };

            return preg_match('/^[\w-]{11}$/', $id) ? "https://www.youtube-nocookie.com/embed/{$id}?rel=0" : null;
        }

        if (in_array($host, ['vimeo.com', 'player.vimeo.com'], true) && preg_match('#^(?:video/)?(\d+)(?:/(\w+))?$#', $path, $match)) {
            $hash = $match[2] ?? (is_string($query['h'] ?? null) ? $query['h'] : null);

            return "https://player.vimeo.com/video/{$match[1]}".($hash ? '?h='.urlencode($hash) : '');
        }

        if ($host === 'drive.google.com' && preg_match('#^file/d/([\w-]+)#', $path, $match)) {
            return "https://drive.google.com/file/d/{$match[1]}/preview";
        }

        return null;
    }
}
