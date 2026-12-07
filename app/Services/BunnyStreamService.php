<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Server-side Bunny Stream API and TUS credential helper.
 *
 * The library API keys are never returned from this class. Only short-lived
 * TUS upload credentials are sent to an authenticated course owner.
 */
class BunnyStreamService
{
    public const TUS_ENDPOINT = 'https://video.bunnycdn.com/tusupload';
    public const PLAYER_ORIGIN = 'https://player.mediadelivery.net';

    public const MAX_UPLOAD_BYTES = 2_147_483_648; // 2 GiB
    public const SIGNATURE_TTL_SECONDS = 12 * 60 * 60;

    public function isConfigured(): bool
    {
        return ctype_digit($this->libraryId())
            && filled(config('services.bunny_stream.api_key'));
    }

    public function libraryId(): string
    {
        return trim((string) config('services.bunny_stream.library_id'));
    }

    public function createVideo(string $title): string
    {
        $this->assertConfigured();

        try {
            $response = Http::acceptJson()
                ->withHeader('AccessKey', (string) config('services.bunny_stream.api_key'))
                ->timeout(30)
                ->post($this->libraryUrl('/videos'), ['title' => $title]);
        } catch (ConnectionException) {
            throw new RuntimeException('Could not connect to the video service. Check the connection and try again.');
        }

        if (! $response->successful()) {
            throw new RuntimeException("The video service could not create the video (HTTP {$response->status()}).");
        }

        $videoId = (string) $response->json('guid', '');
        if (! $this->isVideoId($videoId)) {
            throw new RuntimeException('The video service returned an invalid video reference.');
        }

        return $videoId;
    }

    /**
     * Create the short-lived signature used by Bunny's documented TUS flow:
     * SHA256(library ID + library API key + expiry + video GUID).
     *
     * @return array{endpoint: string, libraryId: string, videoId: string, expirationTime: int, signature: string}
     */
    public function uploadAuthorization(string $videoId): array
    {
        $this->assertConfigured();
        $this->assertVideoId($videoId);

        $libraryId = $this->libraryId();
        if (! ctype_digit($libraryId)) {
            throw new RuntimeException('The video service library configuration is invalid.');
        }
        $expirationTime = time() + self::SIGNATURE_TTL_SECONDS;
        $signature = hash(
            'sha256',
            $libraryId
                . (string) config('services.bunny_stream.api_key')
                . $expirationTime
                . $videoId
        );

        return [
            'endpoint' => self::TUS_ENDPOINT,
            'libraryId' => $libraryId,
            'videoId' => $videoId,
            'expirationTime' => $expirationTime,
            'signature' => $signature,
        ];
    }

    /**
     * Read a video's processing state with the read-only library key when set.
     *
     * @return array{video_id: string, library_id: string, raw_status: int, status: string, progress: int}
     */
    public function videoStatus(string $videoId): array
    {
        $this->assertConfigured();
        $this->assertVideoId($videoId);

        $readKey = config('services.bunny_stream.read_only_api_key')
            ?: config('services.bunny_stream.api_key');

        try {
            $response = Http::acceptJson()
                ->withHeader('AccessKey', (string) $readKey)
                ->timeout(15)
                ->get($this->libraryUrl('/videos/' . $videoId));
        } catch (ConnectionException) {
            throw new RuntimeException('Could not check the video status right now.');
        }

        if (! $response->successful()) {
            throw new RuntimeException("Could not read the video status (HTTP {$response->status()}).");
        }

        $data = $response->json();
        if (! is_array($data)
            || strtolower((string) ($data['guid'] ?? '')) !== strtolower($videoId)
            || (string) ($data['videoLibraryId'] ?? '') !== $this->libraryId()) {
            throw new RuntimeException('The video service returned unexpected video details.');
        }

        $rawStatus = (int) ($data['status'] ?? -1);

        return [
            'video_id' => $videoId,
            'library_id' => $this->libraryId(),
            'raw_status' => $rawStatus,
            'status' => $this->normaliseStatus($rawStatus),
            'progress' => max(0, min(100, (int) ($data['encodeProgress'] ?? 0))),
        ];
    }

    public function embedUrl(string $libraryId, string $videoId): string
    {
        if ($libraryId !== $this->libraryId() || ! $this->isVideoId($videoId)) {
            throw new RuntimeException('The video playback reference is invalid.');
        }

        $url = self::PLAYER_ORIGIN . '/embed/' . rawurlencode($libraryId) . '/' . rawurlencode($videoId);
        $tokenKey = config('services.bunny_stream.embed_token_key');

        if (filled($tokenKey)) {
            $expires = time() + self::SIGNATURE_TTL_SECONDS;
            $token = hash('sha256', (string) $tokenKey . $videoId . $expires);
            $url .= '?' . http_build_query(['token' => $token, 'expires' => $expires]);
        }

        return $url;
    }

    public function normaliseStatus(int $status): string
    {
        return match ($status) {
            0 => 'created',
            1 => 'uploaded',
            2, 3, 7, 8 => 'processing',
            4 => 'ready',
            5 => 'error',
            6 => 'upload_failed',
            default => 'unavailable',
        };
    }

    public function isVideoId(string $videoId): bool
    {
        return (bool) preg_match(
            '/^[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}$/i',
            $videoId
        );
    }

    private function assertConfigured(): void
    {
        if (! $this->isConfigured() || ! ctype_digit($this->libraryId())) {
            throw new RuntimeException('Video uploads are not configured on this Crescias environment yet.');
        }
    }

    private function assertVideoId(string $videoId): void
    {
        if (! $this->isVideoId($videoId)) {
            throw new RuntimeException('The video reference is invalid.');
        }
    }

    private function libraryUrl(string $path): string
    {
        $libraryId = $this->libraryId();
        if (! ctype_digit($libraryId)) {
            throw new RuntimeException('The video service library configuration is invalid.');
        }

        return 'https://video.bunnycdn.com/library/' . rawurlencode($libraryId) . $path;
    }
}
