<?php

namespace App\Models;

use Database\Factories\EntityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Entity extends Model implements HasMedia
{
    /** @use HasFactory<EntityFactory> */
    use HasFactory;

    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'passkey',
        'name',
        'short_name',
        'logo_path',
        'tin',
        'sss_employer_number',
        'philhealth_employer_number',
        'pagibig_employer_number',
        'address',
        'contact_number',
        'email',
        'is_active',
    ];

    protected $hidden = [
        'passkey',
        'tin',
        'sss_employer_number',
        'philhealth_employer_number',
        'pagibig_employer_number',
    ];

    protected function casts(): array
    {
        return [
            'tin' => 'encrypted',
            'sss_employer_number' => 'encrypted',
            'philhealth_employer_number' => 'encrypted',
            'pagibig_employer_number' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'code',
                'name',
                'short_name',
                'address',
                'contact_number',
                'email',
                'is_active',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('logo')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml'])
            ->registerMediaConversions(function (Media $media): void {
                $this->addMediaConversion('optimized')
                    ->performOnCollections('logo')
                    ->nonQueued()
                    ->optimize()
                    ->format('webp')
                    ->quality(90);
            });
    }

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function getMaskedTinAttribute(): string
    {
        return self::maskIdentifier($this->tin);
    }

    public function getLogoUrlAttribute(): string
    {
        return $this->getLogoUrl();
    }

    public function getLogoAbsolutePathAttribute(): string
    {
        return $this->getLogoAbsolutePath();
    }

    public function getLogoUrl(): string
    {
        return $this->resolveLogoUrl();
    }

    public function getLogoAbsolutePath(): string
    {
        return $this->resolveLogoAbsolutePath();
    }

    protected function resolveLogoUrl(): string
    {
        $cacheKey = 'hris.entity_logo_url.'.$this->id;

        return Cache::memo()->remember($cacheKey, 3600, function (): string {
            if (filled($this->logo_path)) {
                $url = $this->resolveLogoFromPath($this->logo_path);
                if ($url) {
                    return $url;
                }
            }

            if ($this->hasMedia('logo')) {
                return $this->getFirstMediaUrl('logo');
            }

            return asset($this->defaultStaticLogoRelativePath());
        });
    }

    protected function resolveLogoAbsolutePath(): string
    {
        $cacheKey = 'hris.entity_logo_path.'.$this->id;

        return Cache::memo()->remember($cacheKey, 3600, function (): string {
            if (filled($this->logo_path)) {
                $path = $this->resolveLogoPathFromPath($this->logo_path);
                if ($path) {
                    return $path;
                }
            }

            if ($this->hasMedia('logo')) {
                return $this->getFirstMediaPath('logo');
            }

            return public_path($this->defaultStaticLogoRelativePath());
        });
    }

    protected function resolveLogoFromPath(string $logoPath): ?string
    {
        $pngPath = preg_replace('/\.jpe?g$/i', '.png', $logoPath);

        if (Storage::disk('public')->exists($pngPath)) {
            return asset('storage/'.$pngPath);
        }

        if (Storage::disk('public')->exists($logoPath)) {
            return asset('storage/'.$logoPath);
        }

        if (file_exists(public_path($pngPath))) {
            return asset($pngPath);
        }

        if (file_exists(public_path($logoPath))) {
            return asset($logoPath);
        }

        $entityImageName = basename($logoPath);
        $pngEntityImageName = preg_replace('/\.jpe?g$/i', '.png', $entityImageName);

        if (file_exists(public_path('images/entities/'.$pngEntityImageName))) {
            return asset('images/entities/'.$pngEntityImageName);
        }

        if (file_exists(public_path('images/entities/'.$entityImageName))) {
            return asset('images/entities/'.$entityImageName);
        }

        return null;
    }

    protected function resolveLogoPathFromPath(string $logoPath): ?string
    {
        $pngPath = preg_replace('/\.jpe?g$/i', '.png', $logoPath);

        if (Storage::disk('public')->exists($pngPath)) {
            return Storage::disk('public')->path($pngPath);
        }

        if (Storage::disk('public')->exists($logoPath)) {
            return Storage::disk('public')->path($logoPath);
        }

        if (file_exists(public_path($pngPath))) {
            return public_path($pngPath);
        }

        if (file_exists(public_path($logoPath))) {
            return public_path($logoPath);
        }

        $entityImageName = basename($logoPath);
        $pngEntityImageName = preg_replace('/\.jpe?g$/i', '.png', $entityImageName);

        if (file_exists(public_path('images/entities/'.$pngEntityImageName))) {
            return public_path('images/entities/'.$pngEntityImageName);
        }

        if (file_exists(public_path('images/entities/'.$entityImageName))) {
            return public_path('images/entities/'.$entityImageName);
        }

        return null;
    }

    protected function defaultStaticLogoRelativePath(): string
    {
        $code = strtolower(str_replace(['_', ' '], '-', (string) $this->code));

        $candidates = match ($code) {
            'stc' => ['images/entities/STC.png', 'images/entities/km100-stc.png', 'images/entities/stc.png', 'images/entities/STC.jpg', 'images/entities/km100-stc.jpg'],
            'km100-petc', 'petc' => ['images/entities/PETC.png', 'images/entities/km100-petc.png', 'images/entities/petc.png', 'images/entities/PETC.jpg', 'images/entities/km100-petc.jpg'],
            'knoah', 'knoahmari', 'knoah-mari' => ['images/entities/Knoah-Mari.png', 'images/entities/knoah-mari.png', 'images/entities/Knoah-Mari.jpg', 'images/entities/knoah-mari.jpg'],
            'redgoose', 'red-goose' => ['images/entities/Red-Goose.png', 'images/entities/red-goose.png', 'images/entities/Red-Goose.jpg', 'images/entities/red-goose.jpg'],
            default => ['images/km100-logo.png', 'images/km100-logo.jpg'],
        };

        foreach ($candidates as $candidate) {
            if (file_exists(public_path($candidate))) {
                return $candidate;
            }
        }

        return $candidates[0];
    }

    public static function maskIdentifier(?string $value): string
    {
        if (blank($value)) {
            return '—';
        }

        $clean = trim($value);
        $len = mb_strlen($clean);

        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        return str_repeat('•', max(4, $len - 4)).mb_substr($clean, -4);
    }

    protected static function booted(): void
    {
        $flushCache = static function (): void {
            Cache::memo()->forget('hris.active_entities_array');
            Cache::forget('hris.active_entities_array');
            Cache::forget('hris.widget.headcount_chart');
        };

        static::saved(function (self $entity) use ($flushCache): void {
            Cache::memo()->forget('hris.entity_logo_url.'.$entity->id);
            Cache::memo()->forget('hris.entity_logo_path.'.$entity->id);
            Cache::forget('hris.entity_logo_url.'.$entity->id);
            Cache::forget('hris.entity_logo_path.'.$entity->id);
            $flushCache();
        });

        static::deleted($flushCache);
        static::restored($flushCache);
    }

    /**
     * Return cached active entities as plain arrays (safe without class unserialization).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function cachedActiveRows(): array
    {
        /** @var array<int, array<string, mixed>> */
        return Cache::memo()->remember(
            'hris.active_entities_array',
            300,
            fn (): array => static::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->get(['id', 'code', 'short_name', 'name', 'logo_path'])
                ->toArray()
        );
    }

    /**
     * @return array<int|string, string>
     */
    public static function cachedOptions(): array
    {
        $options = [];
        foreach (static::cachedActiveRows() as $row) {
            $options[$row['id']] = (string) ($row['short_name'] ?: $row['name']);
        }

        return $options;
    }
}
