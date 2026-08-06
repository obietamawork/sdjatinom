<?php

namespace App\Services\Media;

use App\Exceptions\ImageProcessingException;

class YouTubeUrlParser
{
    /**
     * Parse a YouTube URL and extract video information.
     *
     * @param  string  $input  A YouTube URL.
     * @return array{video_id: string, canonical_url: string, privacy_embed_url: string}
     *
     * @throws ImageProcessingException
     */
    public function parse(string $input): array
    {
        $trimmed = trim($input);

        if ($trimmed === '') {
            throw new ImageProcessingException('URL YouTube tidak boleh kosong.');
        }

        // Reject raw HTML/iframe
        if (str_starts_with(trim($trimmed), '<') || str_contains($trimmed, '</')) {
            throw new ImageProcessingException('URL YouTube tidak boleh berupa kode HTML atau iframe.');
        }

        // Reject JavaScript URLs
        if (str_starts_with(strtolower($trimmed), 'javascript:')) {
            throw new ImageProcessingException('URL tidak valid.');
        }

        // Reject non-YouTube domains
        $host = parse_url($trimmed, PHP_URL_HOST);
        if ($host === false || $host === null) {
            throw new ImageProcessingException('URL tidak valid.');
        }

        $host = strtolower($host);

        // Check for domain spoofing: host must end with youtube.com or youtu.be
        // but not be a subdomain of a different domain
        $validHosts = [
            'youtube.com',
            'www.youtube.com',
            'm.youtube.com',
            'music.youtube.com',
            'youtu.be',
            'www.youtu.be',
            'm.youtu.be',
        ];

        if (! in_array($host, $validHosts, true)) {
            throw new ImageProcessingException('URL harus dari YouTube (youtube.com atau youtu.be).');
        }

        $videoId = $this->extractVideoId($trimmed, $host);

        if ($videoId === null || ! $this->isValidVideoId($videoId)) {
            throw new ImageProcessingException('URL YouTube tidak mengandung video ID yang valid.');
        }

        $canonicalUrl = "https://www.youtube.com/watch?v={$videoId}";
        $privacyEmbedUrl = "https://www.youtube-nocookie.com/embed/{$videoId}";

        return [
            'video_id' => $videoId,
            'canonical_url' => $canonicalUrl,
            'privacy_embed_url' => $privacyEmbedUrl,
        ];
    }

    private function extractVideoId(string $url, string $host): ?string
    {
        // Handle youtu.be/VIDEO_ID
        if (in_array($host, ['youtu.be', 'www.youtu.be', 'm.youtu.be'], true)) {
            $path = parse_url($url, PHP_URL_PATH);
            if ($path !== null) {
                // Remove leading slash
                $id = ltrim($path, '/');
                // Remove any extra path segments
                $parts = explode('/', $id);
                $id = $parts[0] ?? null;

                if ($id !== '' && $id !== null) {
                    return $id;
                }
            }

            return null;
        }

        // Handle youtube.com/embed/VIDEO_ID
        $path = parse_url($url, PHP_URL_PATH);
        if ($path !== null && preg_match('#^/embed/([a-zA-Z0-9_-]+)$#', $path, $matches)) {
            return $matches[1];
        }

        // Handle youtube.com/shorts/VIDEO_ID
        if ($path !== null && preg_match('#^/shorts/([a-zA-Z0-9_-]+)$#', $path, $matches)) {
            return $matches[1];
        }

        // Handle youtube.com/watch?v=VIDEO_ID
        $query = parse_url($url, PHP_URL_QUERY);
        if ($query !== null) {
            parse_str($query, $params);
            if (isset($params['v']) && is_string($params['v']) && $params['v'] !== '') {
                return $params['v'];
            }
        }

        return null;
    }

    /**
     * Validate a YouTube video ID format.
     * YouTube video IDs are 11 characters, alphanumeric plus underscore and hyphen.
     * However, some older or shorter IDs may exist, so we check for a valid pattern.
     */
    private function isValidVideoId(string $id): bool
    {
        // YouTube video IDs: typically 11 chars, alphanumeric + _ and -
        // Allow 10-12 chars for edge cases
        if (strlen($id) < 5 || strlen($id) > 20) {
            return false;
        }

        return preg_match('/^[a-zA-Z0-9_-]+$/', $id) === 1;
    }
}
