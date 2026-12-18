<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Build unique, human-readable slugs for public content URLs.
 */
class SeoSlug
{
    /**
     * Build a unique slug for the given table.
     *
     * Duplicate titles receive a numeric suffix ("-2", "-3") so every public
     * URL stays stable and readable.
     */
    public static function unique(
        string $source,
        string $table,
        string $fallback = 'item',
        ?int $ignoreId = null,
    ): string {
        $base = Str::limit(Str::slug($source), 80, '');
        $base = $base !== '' ? $base : $fallback;

        $slug = $base;
        $suffix = 2;

        while (self::isTaken($table, $slug, $ignoreId)) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * Determine whether another row already uses the slug.
     */
    private static function isTaken(string $table, string $slug, ?int $ignoreId): bool
    {
        return DB::table($table)
            ->where('slug', $slug)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists();
    }
}
