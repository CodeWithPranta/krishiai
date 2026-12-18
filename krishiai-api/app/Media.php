<?php

namespace App;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Small helper around the configured default storage disk.
 *
 * Uploads intentionally use the default disk (Cloudflare R2 through its
 * S3-compatible API) so the same paths can be served through
 * `Storage::disk()->url()`.
 */
class Media
{
    /**
     * Get the disk uploads are stored on.
     */
    public static function disk(): FilesystemAdapter
    {
        return Storage::disk(static::diskName());
    }

    /**
     * Get the name of the disk uploads are stored on.
     */
    public static function diskName(): string
    {
        return config('filesystems.default');
    }

    /**
     * Store an uploaded file and return its path on the disk.
     */
    public static function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, static::diskName());
    }

    /**
     * Store multiple uploaded files and return their paths.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, string>
     */
    public static function storeMany(array $files, string $directory): array
    {
        return array_values(array_map(
            fn (UploadedFile $file): string => static::store($file, $directory),
            $files,
        ));
    }

    /**
     * Resolve the public URL for a stored path.
     */
    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['http://', 'https://'])) {
            return $path;
        }

        $disk = static::disk();
        $config = config('filesystems.disks.'.static::diskName(), []);

        // The local disk is private by default, so its /storage route requires a
        // signed URL. Public disks (for example an S3/R2 bucket) use plain URLs.
        if (($config['driver'] ?? null) === 'local'
            && ($config['visibility'] ?? 'private') !== 'public'
            && ($config['serve'] ?? false)) {
            return $disk->temporaryUrl($path, now()->addDays(7));
        }

        $url = $disk->url($path);

        return Str::startsWith($url, ['http://', 'https://']) ? $url : url($url);
    }

    /**
     * Delete one or more stored files, ignoring any external URLs.
     *
     * @param  array<int, string>|string|null  $paths
     */
    public static function delete(array|string|null $paths): void
    {
        $paths = array_filter(
            (array) $paths,
            fn (mixed $path): bool => is_string($path)
                && $path !== ''
                && ! Str::startsWith($path, ['http://', 'https://']),
        );

        if ($paths !== []) {
            static::disk()->delete(array_values($paths));
        }
    }
}
