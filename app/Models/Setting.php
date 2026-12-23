<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    public const CACHE_KEY = 'hris.settings.all';

    public const TYPED_CACHE_KEY = 'hris.settings.typed';

    protected $fillable = [
        'key',
        'value',
        'type',
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $entries = static::cachedEntries();

        if (! array_key_exists($key, $entries)) {
            return $default;
        }

        $entry = $entries[$key];

        return match ($entry['type']) {
            'int', 'integer' => (int) $entry['value'],
            'float', 'decimal' => (float) $entry['value'],
            'bool', 'boolean' => filter_var($entry['value'], FILTER_VALIDATE_BOOLEAN),
            default => $entry['value'],
        };
    }

    public static function set(string $key, mixed $value, string $type = 'string'): void
    {
        static::query()->updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value, 'type' => $type]
        );

        Cache::memo()->forget(static::CACHE_KEY);
        Cache::memo()->forget(static::TYPED_CACHE_KEY);
        Cache::forget(static::CACHE_KEY);
        Cache::forget(static::TYPED_CACHE_KEY);
    }

    /**
     * @return array<string, string|null>
     */
    public static function allKeyed(): array
    {
        return array_map(
            static fn (array $entry): ?string => $entry['value'],
            static::cachedEntries()
        );
    }

    /**
     * @return array<string, array{value: string|null, type: string}>
     */
    private static function cachedEntries(): array
    {
        /** @var array<string, array{value: string|null, type: string}> */
        return Cache::memo()->remember(
            static::TYPED_CACHE_KEY,
            3600,
            fn (): array => static::query()
                ->get(['key', 'value', 'type'])
                ->keyBy('key')
                ->map(fn (Setting $s): array => ['value' => $s->value, 'type' => $s->type])
                ->all()
        );
    }
}
