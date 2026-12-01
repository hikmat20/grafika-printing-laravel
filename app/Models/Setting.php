<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan situs bertipe key => JSON (profil usaha, hero, CTA, keunggulan, dll).
 * Akses dengan notasi titik: Setting::get('tenant.name').
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'array'];
    }

    /** @return array<string, mixed> */
    public static function allValues(): array
    {
        return Cache::rememberForever('settings.all', function () {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return static::query()->pluck('value', 'key')->all();
        });
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = static::allValues();
        $root = strtok($key, '.');
        $rest = substr($key, strlen($root) + 1);

        if (! array_key_exists($root, $all)) {
            return $default;
        }

        return $rest === '' || $rest === false ? $all[$root] : data_get($all[$root], $rest, $default);
    }

    public static function put(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        static::flush();
    }

    public static function flush(): void
    {
        Cache::forget('settings.all');
    }
}
