<?php

namespace App\Support;

use App\Models\Category;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

/**
 * The site's course mode, chosen by the admin in Site Settings.
 *
 *  - multi:  every category is shown on the public site.
 *  - single: only the courses of one category are shown (e.g. a language-only site).
 *
 * The mode only filters what the public site shows and sells. Purchased courses stay
 * accessible in every mode, and the admin/instructor panels always see all data.
 */
final class SiteMode
{
    public const CACHE_KEY = 'site_settings.row';

    private const CONTAINER_KEY = 'site.settings';

    public const MULTI = 'multi';

    public const SINGLE = 'single';

    public const DEFAULT_BRAND = '#5B3FD9';

    /** Row 1 of site_settings, cached; null before the table exists. */
    public static function settings(): ?SiteSetting
    {
        if (app()->bound(self::CONTAINER_KEY)) {
            return app(self::CONTAINER_KEY);
        }

        try {
            $settings = Cache::rememberForever(self::CACHE_KEY, fn () => SiteSetting::find(1));
        } catch (\Throwable $e) {
            $settings = null; // fresh install / migrating
        }

        app()->instance(self::CONTAINER_KEY, $settings);

        return $settings;
    }

    /** Call after the settings (or a category name) change. */
    public static function forget(): void
    {
        Cache::forget(self::CACHE_KEY);
        app()->forgetInstance(self::CONTAINER_KEY);
    }

    public static function mode(): string
    {
        $s = self::settings();

        return $s && $s->course_mode === self::SINGLE && $s->single_category_id ? self::SINGLE : self::MULTI;
    }

    public static function isSingle(): bool
    {
        return self::mode() === self::SINGLE;
    }

    /** The category single mode is locked to, or null in multi mode. */
    public static function categoryId(): ?int
    {
        return self::isSingle() ? (int) self::settings()->single_category_id : null;
    }

    public static function category(): ?Category
    {
        $id = self::categoryId();

        return $id ? Category::find($id) : null;
    }

    /** Whether a course of this category may be shown/sold on the public site. */
    public static function allowsCategory($categoryId): bool
    {
        return ! self::isSingle() || (int) $categoryId === self::categoryId();
    }

    public static function brandColor(): string
    {
        $color = self::settings()?->brand_color;

        return BrandColor::isValid($color) ? $color : self::DEFAULT_BRAND;
    }
}
