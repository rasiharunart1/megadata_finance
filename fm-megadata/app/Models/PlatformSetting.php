<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Key-value settings untuk platform SaaS (super_admin).
 * Keys: platform_name, platform_logo
 */
class PlatformSetting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Ambil value setting berdasarkan key, dengan fallback default.
     */
    public static function getValue(string $key, ?string $default = null): ?string
    {
        return Cache::remember("platform_setting.{$key}", 3600, function () use ($key, $default) {
            return static::where('key', $key)->value('value') ?? $default;
        });
    }

    /**
     * Set value setting (insert or update).
     */
    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget("platform_setting.{$key}");
    }

    /**
     * Nama platform yang tampil di UI (fallback: config brand.name).
     */
    public static function platformName(): string
    {
        return static::getValue('platform_name') ?: config('brand.name');
    }

    /**
     * URL logo platform (fallback: asset default).
     */
    public static function platformLogoUrl(): string
    {
        $logo = static::getValue('platform_logo');

        if ($logo) {
            return Storage::disk('public')->url($logo);
        }

        return asset('images/logo.svg');
    }

    /**
     * Apakah platform punya custom logo.
     */
    public static function hasCustomLogo(): bool
    {
        return ! empty(static::getValue('platform_logo'));
    }
}
