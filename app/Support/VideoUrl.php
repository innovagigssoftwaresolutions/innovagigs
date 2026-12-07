<?php

namespace App\Support;

/**
 * Recognises supported video sources and builds safe embed URLs.
 *
 * Supported:
 *  - YouTube (watch?v=, youtu.be, /embed/, /shorts/)
 *  - Vimeo (vimeo.com/<id>, player.vimeo.com/video/<id>)
 *  - Direct video files (.mp4, .webm, .mov, .m3u8)
 *
 * Arbitrary URLs are never iframed directly — only the extracted
 * video ID is interpolated into a known-good embed host.
 */
class VideoUrl
{
    public const SOURCE_YOUTUBE = 'youtube';
    public const SOURCE_VIMEO = 'vimeo';
    public const SOURCE_DIRECT = 'direct';
    public const SOURCE_UNKNOWN = 'unknown';

    public static function parse(?string $url): array
    {
        $url = trim((string) $url);

        if ($url === '' || ! str_starts_with($url, 'http')) {
            return ['source' => self::SOURCE_UNKNOWN, 'embed_url' => null, 'video_id' => null];
        }

        if ($id = self::youtubeId($url)) {
            return [
                'source' => self::SOURCE_YOUTUBE,
                'video_id' => $id,
                'embed_url' => 'https://www.youtube.com/embed/' . $id,
            ];
        }

        if ($id = self::vimeoId($url)) {
            return [
                'source' => self::SOURCE_VIMEO,
                'video_id' => $id,
                'embed_url' => 'https://player.vimeo.com/video/' . $id,
            ];
        }

        $path = strtolower((string) parse_url($url, PHP_URL_PATH));

        if (preg_match('/\.(mp4|webm|mov|m3u8)(\?.*)?$/', $path)) {
            return ['source' => self::SOURCE_DIRECT, 'video_id' => null, 'embed_url' => $url];
        }

        return ['source' => self::SOURCE_UNKNOWN, 'embed_url' => null, 'video_id' => null];
    }

    public static function youtubeId(string $url): ?string
    {
        $patterns = [
            '/youtube\.com\/watch\?(?:.*&)?v=([A-Za-z0-9_-]{6,})/',
            '/youtube\.com\/embed\/([A-Za-z0-9_-]{6,})/',
            '/youtube\.com\/shorts\/([A-Za-z0-9_-]{6,})/',
            '/youtu\.be\/([A-Za-z0-9_-]{6,})/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $url, $m)) {
                return $m[1];
            }
        }

        return null;
    }

    public static function vimeoId(string $url): ?string
    {
        if (preg_match('/vimeo\.com\/(?:video\/)?(\d+)/', $url, $m)) {
            return $m[1];
        }

        return null;
    }
}
