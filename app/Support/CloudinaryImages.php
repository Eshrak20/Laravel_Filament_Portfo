<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores images using Cloudinary's signed Upload API.
 */
class CloudinaryImages
{
    public function imagePublicId(string $directory, string $description, string $purpose, string $uploadKey): string
    {
        $settings = new Setting;
        $siteName = $settings->getConnection()->getSchemaBuilder()->hasTable($settings->getTable())
            ? $settings->newQuery()->orderBy('id')->value('site_name')
            : null;

        $brand = Str::slug($siteName ?: config('app.name')) ?: 'portfolio';
        $brand = rtrim(substr($brand, 0, 36), '-');
        $subject = Str::slug($description);
        $purpose = Str::slug($purpose) ?: 'image';
        $label = implode('-', array_unique(array_filter([$subject, $purpose], fn ($part) => $part !== '' && $part !== $brand)));
        $suffix = substr(hash('sha256', $uploadKey), 0, 20);

        // Keep delivery URLs short enough for the existing image columns.
        $labelBudget = max(0, 155 - strlen($directory) - strlen($brand) - strlen($suffix) - 3);
        $label = rtrim(substr($label, 0, $labelBudget), '-');
        $filename = implode('-', array_filter([$brand, $label, $suffix], fn ($part) => $part !== ''));

        return $directory . '/' . $filename;
    }

    /** @param resource $stream */
    public function upload($stream, string $filename, string $publicId): string
    {
        $parameters = [
            'overwrite' => 'false',
            'public_id' => $publicId,
        ];

        if (config('cloudinary.folder_mode') === 'dynamic' && str_contains($publicId, '/')) {
            $parameters['asset_folder'] = dirname($publicId);
        }

        try {
            $response = Http::acceptJson()
                ->connectTimeout(5)
                ->timeout(45)
                ->attach('file', $stream, basename($filename))
                ->post($this->endpoint('upload'), $this->signedParameters($parameters));
        } catch (ConnectionException) {
            throw new RuntimeException('Could not reach Cloudinary.');
        }

        $url = $response->json('secure_url');

        if (! $response->successful() || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new RuntimeException("Cloudinary could not store the image (HTTP {$response->status()}).");
        }

        $prefix = 'https://res.cloudinary.com/' . config('cloudinary.cloud_name') . '/image/upload/';
        $path = substr($url, strlen($prefix));

        if (str_starts_with($url, $prefix) && preg_match('~^v[0-9]+/~', $path)) {
            return $prefix . 'f_auto,q_auto/' . $path;
        }

        return $url;
    }

    public function destroy(string $publicId): void
    {
        $parameters = $this->signedParameters([
            'invalidate' => 'true',
            'public_id' => $publicId,
        ]);

        try {
            $response = Http::asForm()->acceptJson()
                ->connectTimeout(5)
                ->timeout(15)
                ->post($this->endpoint('destroy'), $parameters);
        } catch (ConnectionException) {
            throw new RuntimeException('Could not reach Cloudinary for image deletion.');
        }

        if (! $response->successful() || ! in_array($response->json('result'), ['ok', 'not found'], true)) {
            throw new RuntimeException("Cloudinary image deletion failed (HTTP {$response->status()}).");
        }
    }

    public function deleteEmptyFolder(string $folder): void
    {
        if (! preg_match('~^(blogs|projects|testimonials|courses-and-certifications)/[a-z0-9-]+$~iD', $folder)) {
            throw new RuntimeException('Invalid Cloudinary record folder.');
        }

        $cloud = config('cloudinary.cloud_name');
        $key = config('cloudinary.api_key');
        $secret = config('cloudinary.api_secret');

        if (! $cloud || ! $key || ! $secret) {
            throw new RuntimeException('Cloudinary credentials are missing.');
        }

        $endpoint = 'https://api.cloudinary.com/v1_1/' . rawurlencode($cloud) . '/folders/' . $folder;
        $response = Http::withBasicAuth($key, $secret)
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->delete($endpoint);

        if (! $response->successful() && $response->status() !== 404) {
            throw new RuntimeException("Cloudinary folder deletion failed (HTTP {$response->status()}).");
        }
    }

    public function publicId(string $url): ?string
    {
        $parts = parse_url($url);
        $cloud = config('cloudinary.cloud_name');

        if (! $cloud || strtolower($parts['host'] ?? '') !== 'res.cloudinary.com'
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)) {
            return null;
        }

        $path = rawurldecode($parts['path'] ?? '');
        $prefix = '/' . $cloud . '/image/upload/';

        if (! str_starts_with($path, $prefix)) {
            return null;
        }

        $path = substr($path, strlen($prefix));

        // Versioned URLs can include transformations before the asset path.
        $path = preg_replace('~^(?:[^/]+/)*?v[0-9]+/~', '', $path);
        $publicId = preg_replace('~\.[a-z0-9]+$~i', '', $path);

        return $publicId && preg_match('~^[a-z0-9_.-]+(?:/[a-z0-9_.-]+)*$~iD', $publicId)
            ? $publicId
            : null;
    }

    private function signedParameters(array $parameters): array
    {
        $key = config('cloudinary.api_key');
        $secret = config('cloudinary.api_secret');

        if (! config('cloudinary.cloud_name') || ! $key || ! $secret) {
            throw new RuntimeException('Cloudinary credentials are missing.');
        }

        $parameters['timestamp'] = (string) now()->timestamp;
        ksort($parameters);

        return [
            ...$parameters,
            'api_key' => $key,
            'signature' => hash('sha256', urldecode(http_build_query($parameters)) . $secret),
        ];
    }

    private function endpoint(string $action): string
    {
        return 'https://api.cloudinary.com/v1_1/' . rawurlencode(config('cloudinary.cloud_name')) . '/image/' . $action;
    }

    public static function isRemote(string $path): bool
    {
        return preg_match('~^https?://~i', $path) === 1;
    }

    public static function url(?string $path): ?string
    {
        if (! $path || self::isRemote($path)) {
            return $path ?: null;
        }

        return asset('storage/' . $path);
    }
}
