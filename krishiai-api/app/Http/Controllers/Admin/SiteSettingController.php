<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Http\Resources\SiteSettingResource;
use App\Media;
use App\Models\SiteSetting;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;

class SiteSettingController extends Controller
{
    /**
     * File fields mapped to the setting key they overwrite.
     *
     * @var array<string, string>
     */
    private const IMAGE_FIELDS = [
        'logo' => 'logo_url',
        'logo_dark' => 'logo_dark_url',
        'favicon' => 'favicon_url',
        'og_image' => 'og_image_url',
    ];

    /**
     * List every setting for the admin SEO/AEO editor.
     */
    public function index(): AnonymousResourceCollection
    {
        return SiteSettingResource::collection(
            SiteSetting::query()->orderBy('group')->orderBy('key')->get(),
        );
    }

    /**
     * Update settings and uploaded brand assets, then flush the public cache.
     */
    public function update(UpdateSiteSettingsRequest $request): AnonymousResourceCollection
    {
        /** @var Collection<string, SiteSetting> $existing */
        $existing = SiteSetting::query()->get()->keyBy('key');

        $values = $request->input('settings', []);

        if (! is_array($values)) {
            $values = [];
        }

        $flatValues = $request->except([
            'settings',
            ...array_keys(self::IMAGE_FIELDS),
        ]);

        foreach ([...$values, ...$flatValues] as $key => $value) {
            $setting = $existing->get($key);

            if ($setting === null) {
                continue;
            }

            $setting->update(['value' => $this->normalizeValue($value)]);
        }

        foreach (self::IMAGE_FIELDS as $field => $settingKey) {
            if (! $request->hasFile($field)) {
                continue;
            }

            $setting = $existing->get($settingKey);

            if ($setting === null) {
                continue;
            }

            Media::delete($setting->value);

            $setting->update([
                'value' => Media::store($request->file($field), 'site'),
            ]);
        }

        SiteSetting::flushCache();

        return SiteSettingResource::collection(
            SiteSetting::query()->orderBy('group')->orderBy('key')->get(),
        );
    }

    /**
     * Store setting values as strings while preserving JSON and booleans.
     */
    private function normalizeValue(mixed $value): ?string
    {
        return match (true) {
            $value === null => null,
            is_bool($value) => $value ? '1' : '0',
            is_array($value) => json_encode($value, JSON_UNESCAPED_UNICODE) ?: null,
            default => (string) $value,
        };
    }
}
