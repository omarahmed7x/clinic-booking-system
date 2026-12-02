<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** إعدادات العيادة (key/value). بتتقري مرة واحدة في الطلب. */
class Setting extends Model
{
    public $incrementing = false;

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'cancel_hours_before' => '2',
        'reschedule_hours_before' => '12',
        'currency' => 'جنيه',
        'holidays' => '',
        'notify_in_site' => '1',
    ];

    private static ?array $cache = null;

    public static function all_(): array
    {
        return self::$cache ??= self::query()->pluck('value', 'key')->all();
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::all_()[$key] ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function put(string $key, ?string $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value, 'updated_at' => now()]);
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    /** رابط لوجو العيادة (أو null لو مفيش لوجو مرفوع) */
    public static function logoUrl(): ?string
    {
        $path = self::get('clinic_logo');

        // يتقدم من روت الميديا (من غير symlink) + نسخة بتتغير مع كل رفع عشان الكاش
        return ($path && Storage::disk('local')->exists($path)) ? route('media.logo').'?v='.(int) self::get('clinic_logo_v', '0') : null;
    }

    /** @return string[] تواريخ الإجازات الرسمية YYYY-MM-DD */
    public static function holidays(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[\s,]+/', (string) self::get('holidays', '')))));
    }

    /** @return int[] أيام الأسبوع المغلقة فيها العيادة كلها (0=الأحد .. 6=السبت) */
    public static function closedWeekdays(): array
    {
        return array_values(array_unique(array_filter(
            array_map('intval', array_filter(preg_split('/[\s,]+/', trim((string) self::get('closed_weekdays', ''))), fn ($v) => $v !== '')),
            fn ($d) => $d >= 0 && $d <= 6
        )));
    }
}
