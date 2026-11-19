<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

#[Fillable(['key', 'value', 'type', 'group', 'label'])]
class Setting extends Model
{
    /**
     * Cache key yang menampung seluruh setting dalam satu array.
     */
    public const CACHE_KEY = 'sip-perpus.settings';

    /**
     * Tipe nilai yang didukung beserta cast-nya.
     *
     * @var array<string, array{cast: 'int'|'float'|'bool'|'json'|'string', label: string}>
     */
    public const TYPES = [
        'string' => ['cast' => 'string', 'label' => 'Teks'],
        'int' => ['cast' => 'int', 'label' => 'Bilangan bulat'],
        'float' => ['cast' => 'float', 'label' => 'Bilangan desimal'],
        'bool' => ['cast' => 'bool', 'label' => 'Ya / Tidak'],
        'json' => ['cast' => 'json', 'label' => 'JSON'],
    ];

    protected static function booted(): void
    {
        static::saved(fn () => static::flushCache());
        static::deleted(fn () => static::flushCache());
    }

    /**
     * Ambil satu nilai setting. Seluruh setting di-cache sekali agar tidak
     * menambah query di setiap request.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        return static::allCached()[$key] ?? $default;
    }

    /**
     * Simpan atau perbarui satu nilai setting.
     */
    public static function set(string $key, mixed $value, ?string $type = null, string $group = 'umum', ?string $label = null): self
    {
        $type ??= static::detectType($value);

        [$stored, $type] = static::serialize($value, $type);

        if ($label === null) {
            $label = static::query()->where('key', $key)->value('label');
        }

        return static::updateOrCreate(
            ['key' => $key],
            ['value' => $stored, 'type' => $type, 'group' => $group, 'label' => $label],
        );
    }

    /**
     * Seluruh setting dalam bentuk array asosiatif (nilai sudah di-cast).
     *
     * @return array<string, mixed>
     */
    public static function allCached(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function (): array {
            return static::query()
                ->get()
                ->mapWithKeys(fn (self $setting): array => [$setting->key => $setting->castValue()])
                ->all();
        });
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    protected function castValue(): mixed
    {
        return match ($this->type) {
            'int' => (int) $this->value,
            'float' => (float) $this->value,
            'bool' => filter_var($this->value, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode((string) $this->value, true) ?? [],
            default => $this->value,
        };
    }

    protected static function detectType(mixed $value): string
    {
        return match (true) {
            is_bool($value) => 'bool',
            is_int($value) => 'int',
            is_float($value) => 'float',
            is_array($value) => 'json',
            default => 'string',
        };
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected static function serialize(mixed $value, string $type): array
    {
        $type = array_key_exists($type, self::TYPES) ? $type : 'string';

        return match ($type) {
            'int' => [(string) (int) $value, 'int'],
            'float' => [(string) (float) $value, 'float'],
            'bool' => [$value ? '1' : '0', 'bool'],
            'json' => [(string) json_encode($value), 'json'],
            default => [$value === null ? null : (string) $value, 'string'],
        };
    }
}
