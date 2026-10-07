<?php

namespace App\Services\Settings;

use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

class SiteSettingService
{
    /**
     * The cache key for site settings.
     */
    protected const CACHE_KEY = 'site_settings_main';

    /**
     * The cache TTL in seconds (24 hours).
     */
    protected const CACHE_TTL = 86400;

    /**
     * The cached settings instance for the current request.
     */
    protected ?SiteSetting $memoized = null;

    /**
     * Get the main site setting, with fallback.
     */
    public function get(): SiteSetting
    {
        if ($this->memoized !== null) {
            return $this->memoized;
        }

        $cached = Cache::get(self::CACHE_KEY);

        // Older releases cached a serialized Eloquent model. That value can
        // become __PHP_Incomplete_Class after a deployment or dependency
        // update, so discard anything except the new scalar attribute array.
        if ($cached !== null && ! is_array($cached)) {
            Cache::forget(self::CACHE_KEY);
        }

        $attributes = Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return SiteSetting::where('setting_key', 'main')->first()?->getAttributes();
        });

        if (is_array($attributes)) {
            $this->memoized = new SiteSetting;
            $this->memoized->setRawAttributes($attributes, true);
            $this->memoized->exists = true;
        }

        // Return a fallback instance if no row exists
        if ($this->memoized === null) {
            $this->memoized = $this->fallback();
        }

        return $this->memoized;
    }

    /**
     * Get a specific setting value with fallback.
     */
    public function getValue(string $key, mixed $default = null): mixed
    {
        $settings = $this->get();

        return $settings->$key ?? $default;
    }

    /**
     * Get the school name with fallback.
     */
    public function schoolName(): string
    {
        return $this->getValue('school_name', 'SD Negeri 1 Jatinom');
    }

    /**
     * Get the school short name with fallback.
     */
    public function schoolShortName(): string
    {
        $shortName = trim((string) $this->getValue('school_short_name'));

        if ($shortName !== '') {
            return $shortName;
        }

        $schoolName = $this->schoolName();

        return $schoolName === 'SD Negeri 1 Jatinom' ? 'SDN 1 Jatinom' : $schoolName;
    }

    /**
     * Update or create the main site setting.
     */
    public function update(array $data): SiteSetting
    {
        $data['setting_key'] = 'main';

        $settings = SiteSetting::where('setting_key', 'main')->first();

        if ($settings) {
            $settings->update($data);
        } else {
            $settings = SiteSetting::create($data);
        }

        // Clear memoized and cache
        $this->memoized = null;
        Cache::forget(self::CACHE_KEY);

        return $settings;
    }

    /**
     * Create a fallback instance with default values.
     */
    protected function fallback(): SiteSetting
    {
        $settings = new SiteSetting;
        $settings->setting_key = 'main';
        $settings->school_name = 'SD Negeri 1 Jatinom';
        $settings->school_short_name = null;
        $settings->tagline = null;
        $settings->principal_name = null;
        $settings->address = null;
        $settings->phone = null;
        $settings->email = null;
        $settings->office_hours = null;
        $settings->maps_url = null;
        $settings->maps_embed_url = null;
        $settings->facebook_url = null;
        $settings->instagram_url = null;
        $settings->youtube_url = null;
        $settings->meta_description = null;
        $settings->footer_text = null;

        return $settings;
    }
}
