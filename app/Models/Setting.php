<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    protected static function booted(): void
    {
        $forget = fn (self $setting) => Cache::forget(static::cacheKey($setting->key));

        static::saved($forget);
        static::deleted($forget);
    }

    private static function cacheKey(string $key): string
    {
        return 'pos.settings.'.$key;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = Cache::rememberForever(
            static::cacheKey($key),
            fn () => static::query()->where('key', $key)->first()?->value,
        );

        return $value ?? $default;
    }

    public static function put(string $key, mixed $value, string $group = 'general'): static
    {
        return static::updateOrCreate(['key' => $key], ['value' => $value, 'group' => $group]);
    }
}
