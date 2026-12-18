<?php

namespace App\Models;

use App\Media;
use App\SettingGroup;
use App\SettingType;
use Database\Factories\SiteSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['group', 'key', 'value', 'type'])]
class SiteSetting extends Model
{
    /** @use HasFactory<SiteSettingFactory> */
    use HasFactory;

    /**
     * Cache key holding the resolved public settings payload.
     */
    public const CACHE_KEY = 'site-settings';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group' => SettingGroup::class,
            'type' => SettingType::class,
        ];
    }

    /**
     * Resolve every public setting into its typed presentation value.
     *
     * @return array<string, mixed>
     */
    public static function publicValues(): array
    {
        return Cache::remember(
            self::CACHE_KEY,
            now()->addHour(),
            fn (): array => self::query()
                ->get()
                ->mapWithKeys(fn (SiteSetting $setting): array => [
                    $setting->key => $setting->presentedValue(),
                ])
                ->all(),
        );
    }

    /**
     * Clear the cached public payload.
     */
    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * Get the value in the shape API consumers expect.
     */
    public function presentedValue(): mixed
    {
        return match ($this->type) {
            SettingType::Image => Media::url($this->value),
            SettingType::Json => $this->decodedJson(),
            SettingType::Boolean => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            default => $this->value,
        };
    }

    /**
     * Decode a JSON setting, falling back to the raw string when invalid.
     */
    private function decodedJson(): mixed
    {
        if (blank($this->value)) {
            return null;
        }

        return json_decode($this->value, true) ?? $this->value;
    }
}
