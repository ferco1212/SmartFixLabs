<?php

namespace App\Support;

use AzureOss\Storage\Blob\BlobServiceClient;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaStorage
{
    public static function disk(): string
    {
        static $resolvedDisk = null;

        if (is_string($resolvedDisk)) {
            return $resolvedDisk;
        }

        $strictMode = self::isMediaStrictMode();
        $preferred = trim((string) config('filesystems.media_disk', $strictMode ? 'azure' : 'public'));
        if ($preferred === '') {
            $preferred = $strictMode ? 'azure' : 'public';
        }

        $disks = (array) config('filesystems.disks', []);

        if ($strictMode && $preferred !== 'azure') {
            Log::error('Configuracion invalida de media disk en modo estricto.', [
                'preferred_disk' => $preferred,
                'strict_mode' => true,
            ]);

            throw new \RuntimeException('Configuracion invalida: con MEDIA_STRICT_MODE=true, MEDIA_DISK debe ser "azure".');
        }

        if (!array_key_exists($preferred, $disks)) {
            if ($strictMode) {
                Log::error('Media disk no existe en filesystems.disks y modo estricto esta activo.', [
                    'preferred_disk' => $preferred,
                    'strict_mode' => true,
                ]);

                throw new \RuntimeException("Configuracion invalida: el media disk [{$preferred}] no existe.");
            }

            $resolvedDisk = 'public';

            return $resolvedDisk;
        }

        if ($preferred === 'azure') {
            $azureConfig = (array) ($disks['azure'] ?? []);

            if (!self::isAzureConfigured($azureConfig)) {
                $logContext = [
                    'preferred_disk' => $preferred,
                    'strict_mode' => $strictMode,
                ];

                if ($strictMode) {
                    Log::error('Azure media disk no configurado. Se rechaza fallback local por modo estricto.', $logContext);
                    throw new \RuntimeException('Azure Blob no esta configurado (faltan AZURE_STORAGE_CONNECTION_STRING o AZURE_STORAGE_CONTAINER).');
                }

                Log::warning('Azure media disk no configurado. Se usara disco public como fallback.', $logContext);
                $resolvedDisk = 'public';

                return $resolvedDisk;
            }

            if ($strictMode && !self::isAzureConfiguredAndReachable($azureConfig)) {
                Log::error('Azure media disk configurado pero sin conectividad/autenticacion valida. Se bloquea almacenamiento.', [
                    'preferred_disk' => $preferred,
                    'strict_mode' => true,
                ]);
                throw new \RuntimeException('No se pudo validar conectividad/autenticacion con Azure Blob Storage en modo estricto.');
            }

            if (!$strictMode && !self::isAzureConfiguredAndReachable($azureConfig)) {
                Log::warning('Azure media disk configurado pero sin verificacion de conectividad. Se mantiene disco azure.', [
                    'preferred_disk' => $preferred,
                    'strict_mode' => $strictMode,
                ]);
            }
        }

        $resolvedDisk = $preferred;

        return $resolvedDisk;
    }

    private static function isMediaStrictMode(): bool
    {
        $raw = config('filesystems.media_strict_mode', app()->environment('production'));

        if (is_bool($raw)) {
            return $raw;
        }

        $parsed = filter_var($raw, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        return $parsed ?? app()->environment('production');
    }

    public static function storeUploadedFile(UploadedFile $file, string $directory): ?string
    {
        $disk = self::disk();
        $path = trim($directory, '/');

        try {
            $stored = $file->store($path, $disk);
            if (is_string($stored) && $stored !== '') {
                return $stored;
            }
        } catch (\Throwable $e) {
            Log::error('Error guardando archivo en almacenamiento.', [
                'disk' => $disk,
                'directory' => $path,
                'message' => $e->getMessage(),
            ]);

            if (self::mustFailOnStorageError($disk)) {
                throw new \RuntimeException('No se pudo guardar archivo en Azure Blob Storage.', previous: $e);
            }
        }

        if ($disk !== 'public' && self::shouldFallbackToPublic($disk)) {
            try {
                $fallback = $file->store($path, 'public');
                if (is_string($fallback) && $fallback !== '') {
                    Log::warning('Se guardo archivo en disco public como fallback.', [
                        'original_disk' => $disk,
                        'fallback_disk' => 'public',
                        'path' => $fallback,
                    ]);

                    return $fallback;
                }
            } catch (\Throwable $e) {
                Log::error('Fallo fallback a disco public.', [
                    'original_disk' => $disk,
                    'directory' => $path,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return null;
    }

    private static function shouldFallbackToPublic(string $disk): bool
    {
        if (self::isMediaStrictMode()) {
            return false;
        }

        $raw = config('filesystems.media_fallback_to_public');
        if ($raw !== null) {
            if (is_bool($raw)) {
                return $raw;
            }

            $parsed = filter_var($raw, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
            if ($parsed !== null) {
                return $parsed;
            }
        }

        if ($disk === 'azure') {
            return false;
        }

        return app()->environment('local', 'testing');
    }

    public static function businessDirectory(int $businessId, string ...$segments): string
    {
        $prefix = trim((string) config('filesystems.media_prefix', 'businesses'), '/');
        $base = $prefix . '/' . $businessId;

        foreach ($segments as $segment) {
            $segment = trim($segment, '/');
            if ($segment === '') {
                continue;
            }

            $base .= '/' . $segment;
        }

        return $base;
    }

    public static function inventoryItemsDirectory(int $businessId, ?int $itemId = null): string
    {
        $segments = ['inventory', 'items'];

        if ($itemId !== null) {
            $segments[] = (string) $itemId;
        }

        return self::businessDirectory($businessId, ...$segments);
    }

    public static function catalogProductsDirectory(int $businessId, ?int $productId = null): string
    {
        $segments = ['catalog', 'products'];

        if ($productId !== null) {
            $segments[] = (string) $productId;
        }

        return self::businessDirectory($businessId, ...$segments);
    }

    public static function ticketPhotosDirectory(int $businessId, string $ticketId): string
    {
        return self::businessDirectory($businessId, 'tickets', $ticketId, 'photos');
    }

    public static function storeBase64Image(string $dataUri, string $directory, string $namePrefix = 'img'): ?string
    {
        if (!preg_match('/^data:image\/(\w+);base64,/', $dataUri, $type)) {
            return null;
        }

        $extension = strtolower($type[1]);
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return null;
        }

        $payload = substr($dataUri, strpos($dataUri, ',') + 1);
        $payload = str_replace(' ', '+', $payload);
        $binary = base64_decode($payload, true);
        if ($binary === false) {
            return null;
        }

        $path = trim($directory, '/') . '/' . $namePrefix . '-' . Str::uuid() . '.' . $extension;
        $disk = self::disk();

        try {
            $stored = Storage::disk($disk)->put($path, $binary);
            if ($stored !== true) {
                Log::warning('No se pudo guardar imagen en almacenamiento.', [
                    'disk' => $disk,
                    'path' => $path,
                ]);

                if (self::mustFailOnStorageError($disk)) {
                    throw new \RuntimeException('No se pudo guardar imagen en Azure Blob Storage.');
                }

                return null;
            }
        } catch (\Throwable $e) {
            Log::error('Error guardando imagen en almacenamiento.', [
                'disk' => $disk,
                'path' => $path,
                'message' => $e->getMessage(),
            ]);

            if (self::mustFailOnStorageError($disk)) {
                throw new \RuntimeException('No se pudo guardar imagen en Azure Blob Storage.', previous: $e);
            }

            return null;
        }

        return $path;
    }

    public static function deleteIfExists(?string $path): void
    {
        if (!$path) {
            return;
        }

        $normalized = self::normalizePath($path);
        if (!$normalized) {
            return;
        }

        foreach (self::candidateDisksForPathOperations() as $disk) {
            try {
                if (Storage::disk($disk)->exists($normalized)) {
                    Storage::disk($disk)->delete($normalized);
                }
            } catch (\Throwable $e) {
                Log::warning('No se pudo eliminar archivo en disco.', [
                    'disk' => $disk,
                    'path' => $normalized,
                    'message' => $e->getMessage(),
                ]);
            }
        }
    }

    public static function url(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        $disk = self::disk();
        $strictMode = self::isMediaStrictMode();
        $normalized = self::normalizePath($path) ?? $path;

        if (Str::startsWith($normalized, ['http://', 'https://'])) {
            return $normalized;
        }

        if ($disk === 'azure') {
            $azureUrl = self::tryAzureUrl($normalized);
            if ($azureUrl) {
                return $azureUrl;
            }

            if ($strictMode) {
                return null;
            }

            $publicFallback = self::urlFromDiskIfExists('public', $normalized);
            if ($publicFallback) {
                return $publicFallback;
            }

            $localFallback = self::urlFromDiskIfExists('local', $normalized);
            if ($localFallback) {
                return $localFallback;
            }
        }

        try {
            if (in_array($disk, ['public', 'local'], true) && !Storage::disk($disk)->exists($normalized)) {
                return null;
            }

            return Storage::disk($disk)->url($normalized);
        } catch (\Throwable) {
            if (Str::startsWith($path, 'storage/')) {
                return asset($path);
            }

            return $path;
        }
    }

    private static function tryAzureUrl(string $path): ?string
    {
        try {
            if (!Storage::disk('azure')->exists($path)) {
                return null;
            }
        } catch (\Throwable $e) {
            Log::warning('No se pudo validar existencia de archivo en Azure.', [
                'path' => $path,
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        if (!self::shouldUseAzureTemporaryUrls()) {
            return self::azureDirectUrl($path);
        }

        $ttlMinutes = max(1, (int) config('filesystems.media_temporary_url_minutes', 30));

        try {
            return Storage::disk('azure')->temporaryUrl(
                $path,
                now()->addMinutes($ttlMinutes)
            );
        } catch (\Throwable $e) {
            Log::warning('No se pudo generar URL temporal de Azure. Se intentara URL directa del blob.', [
                'path' => $path,
                'message' => $e->getMessage(),
            ]);

            return self::azureDirectUrl($path);
        }
    }

    private static function azureDirectUrl(string $path): ?string
    {
        try {
            return Storage::disk('azure')->url($path);
        } catch (\Throwable $e) {
            Log::warning('No se pudo generar URL directa de Azure Blob.', [
                'path' => $path,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    private static function shouldUseAzureTemporaryUrls(): bool
    {
        $raw = config('filesystems.disks.azure.use_temporary_urls', true);

        if (is_bool($raw)) {
            return $raw;
        }

        $parsed = filter_var($raw, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);

        return $parsed ?? true;
    }

    private static function urlFromDiskIfExists(string $disk, string $path): ?string
    {
        try {
            if (!Storage::disk($disk)->exists($path)) {
                return null;
            }

            return Storage::disk($disk)->url($path);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Keep delete operations safe when files were stored on fallback disks.
     *
     * @return array<int, string>
     */
    private static function candidateDisksForPathOperations(): array
    {
        if (self::isMediaStrictMode() && self::disk() === 'azure') {
            return ['azure'];
        }

        $ordered = [
            self::disk(),
            'public',
            'local',
        ];

        return array_values(array_unique(array_filter($ordered)));
    }

    public static function normalizePath(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            $path = self::extractPathFromUrl($path);
            if (!$path) {
                return null;
            }
        }

        if (Str::startsWith($path, 'storage/')) {
            return substr($path, 8);
        }

        $diskUrl = trim((string) config('filesystems.disks.' . self::disk() . '.url', ''));
        if ($diskUrl !== '') {
            $diskUrl = rtrim($diskUrl, '/') . '/';
            if (Str::startsWith($path, $diskUrl)) {
                return substr($path, strlen($diskUrl));
            }
        }

        return $path;
    }

    private static function extractPathFromUrl(string $url): ?string
    {
        $parsedPath = parse_url($url, PHP_URL_PATH);
        if (!is_string($parsedPath) || $parsedPath === '') {
            return null;
        }

        $normalized = ltrim($parsedPath, '/');
        if ($normalized === '') {
            return null;
        }

        if (Str::startsWith($normalized, 'storage/')) {
            return substr($normalized, 8);
        }

        $container = trim((string) config('filesystems.disks.' . self::disk() . '.container', ''), '/');
        if ($container !== '' && Str::startsWith($normalized, $container . '/')) {
            return substr($normalized, strlen($container) + 1);
        }

        $mediaPrefix = trim((string) config('filesystems.media_prefix', 'businesses'), '/');
        if ($mediaPrefix !== '') {
            if ($normalized === $mediaPrefix || Str::startsWith($normalized, $mediaPrefix . '/')) {
                return $normalized;
            }

            $segments = explode('/', $normalized);
            if (count($segments) > 1 && $segments[1] === $mediaPrefix) {
                return implode('/', array_slice($segments, 1));
            }
        }

        return $normalized;
    }

    private static function isAzureConfigured(array $diskConfig): bool
    {
        $connectionString = trim((string) ($diskConfig['connection_string'] ?? ''));
        $container = trim((string) ($diskConfig['container'] ?? ''));

        return $connectionString !== '' && $container !== '';
    }

    private static function isAzureConfiguredAndReachable(array $diskConfig): bool
    {
        $connectionString = trim((string) ($diskConfig['connection_string'] ?? ''));
        $container = trim((string) ($diskConfig['container'] ?? ''));

        if ($connectionString === '' || $container === '') {
            return false;
        }

        $host = self::resolveAzureHost($diskConfig, $connectionString);
        if ($host === null) {
            return false;
        }

        $resolved = gethostbyname($host);

        if ($resolved === $host) {
            return false;
        }

        return self::isAzureAuthenticated($connectionString, $container);
    }

    private static function resolveAzureHost(array $diskConfig, string $connectionString): ?string
    {
        $diskUrl = trim((string) ($diskConfig['url'] ?? ''));
        if ($diskUrl !== '') {
            $parsedHost = parse_url($diskUrl, PHP_URL_HOST);
            if (is_string($parsedHost) && $parsedHost !== '') {
                return $parsedHost;
            }
        }

        if (preg_match('/AccountName=([^;]+)/i', $connectionString, $matches) === 1) {
            $accountName = strtolower(trim((string) $matches[1]));
            if ($accountName !== '') {
                return $accountName . '.blob.core.windows.net';
            }
        }

        return null;
    }

    private static function isAzureAuthenticated(string $connectionString, string $container): bool
    {
        try {
            $serviceClient = BlobServiceClient::fromConnectionString($connectionString);
            $containerClient = $serviceClient->getContainerClient($container);

            return $containerClient->exists();
        } catch (\Throwable $e) {
            Log::warning('No se pudo autenticar contra Azure Blob para media disk.', [
                'container' => $container,
                'message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    private static function mustFailOnStorageError(string $disk): bool
    {
        return self::isMediaStrictMode() && $disk === 'azure';
    }
}
