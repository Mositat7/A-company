<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const CACHE_KEY = 'catalogue.settings';

    /**
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'site_name' => 'گروه آرسام',
        'site_logo' => '',
        'about' => 'گروه آرسام مجموعه‌ای از کالاهای خانگی، دیجیتال و تجهیزات اداری را در یک کاتالوگ معرفی می‌کند.',
        'seo_title' => 'گروه آرسام | معرفی مجموعه',
        'seo_description' => 'صفحهٔ معرفی گروه آرسام و ورودی کاتالوگ محصولات خانه و محل کار',
        'seo_keywords' => 'گروه آرسام، کاتالوگ محصولات، لوازم خانگی، تجهیزات اداری',
        'seo_image' => '',
    ];

    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Load every stored setting merged over the defaults, cached for speed.
     *
     * @return array<string, string>
     */
    public static function all($columns = ['*']): array
    {
        /** @var array<string, string> $values */
        $values = Cache::remember(
            self::CACHE_KEY,
            (int) config('catalogue.settings_cache_seconds', 300),
            static function (): array {
                $stored = self::query()->pluck('value', 'key')->all();
                $values = self::DEFAULTS;

                foreach (self::DEFAULTS as $key => $default) {
                    $value = $stored[$key] ?? null;
                    $values[$key] = $value === null ? $default : (string) $value;
                }

                return $values;
            }
        );

        return $values;
    }

    /**
     * @param  array<string, string>  $values
     */
    public static function put(array $values): void
    {
        foreach (self::DEFAULTS as $key => $default) {
            if (! array_key_exists($key, $values)) {
                continue;
            }

            self::query()->updateOrCreate(['key' => $key], ['value' => (string) $values[$key]]);
        }

        self::forgetCache();
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
