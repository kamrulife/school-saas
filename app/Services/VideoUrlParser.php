<?php

namespace App\Services;

class VideoUrlParser
{
    /**
     * Parse a YouTube, Facebook, or Google Drive video URL into an embed payload.
     *
     * @return array{provider: string|null, embed_url: string|null, video_id: string|null}
     */
    public static function parse(?string $url): array
    {
        $url = trim((string) $url);
        if ($url === '') {
            return ['provider' => null, 'embed_url' => null, 'video_id' => null];
        }

        // 1. YouTube: youtube.com/watch?v=, youtu.be/, youtube.com/shorts/, youtube.com/embed/
        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|shorts/|embed/|live/)|youtu\.be/)([A-Za-z0-9_-]{6,})~i', $url, $m)) {
            $id = $m[1];

            return [
                'provider' => 'youtube',
                'video_id' => $id,
                'embed_url' => "https://www.youtube.com/embed/{$id}?enablejsapi=1&rel=0&mute=1&playsinline=1",
            ];
        }

        // 2. Facebook: facebook.com/.../videos/..., facebook.com/watch, fb.watch/...
        if (preg_match('~(?:facebook\.com|fb\.watch)~i', $url)) {
            $encoded = rawurlencode($url);

            return [
                'provider' => 'facebook',
                'video_id' => null,
                'embed_url' => "https://www.facebook.com/plugins/video.php?href={$encoded}&show_text=0&autoplay=1&muted=1",
            ];
        }

        // 3. Google Drive: drive.google.com/file/d/{id}/view or drive.google.com/open?id={id}
        if (preg_match('~drive\.google\.com/(?:file/d/([A-Za-z0-9_-]+)|open\?(?:.*&)?id=([A-Za-z0-9_-]+))~i', $url, $m)) {
            $id = $m[1] !== '' ? $m[1] : ($m[2] ?? '');
            if ($id !== '') {
                return [
                    'provider' => 'gdrive',
                    'video_id' => $id,
                    'embed_url' => "https://drive.google.com/file/d/{$id}/preview",
                ];
            }
        }

        return ['provider' => null, 'embed_url' => null, 'video_id' => null];
    }
}
