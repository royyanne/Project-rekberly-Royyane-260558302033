<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'key',
    'value',
    'type',
    'description',
    'updated_by',
])]
class PlatformSetting extends Model
{
    private const CACHE_PREFIX = 'platform_setting:';

    protected static function booted(): void
    {
        static::saved(function (PlatformSetting $setting): void {
            static::forgetCache($setting->key);
        });

        static::deleted(function (PlatformSetting $setting): void {
            static::forgetCache($setting->key);
        });
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by')->withTrashed();
    }

    public static function cacheKey(string $key): string
    {
        return self::CACHE_PREFIX.$key;
    }

    public static function forgetCache(string $key): void
    {
        Cache::forget(static::cacheKey($key));
    }

    public static function getValue(string $key, mixed $default = null): mixed
    {
        /** @var array{exists: bool, value: mixed} $cached */
        $cached = Cache::remember(static::cacheKey($key), now()->addMinutes(5), function () use ($key): array {
            $setting = static::query()->where('key', $key)->first();

            return [
                'exists' => $setting !== null,
                'value' => $setting?->value,
            ];
        });

        return $cached['exists'] ? $cached['value'] : $default;
    }
}
