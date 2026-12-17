<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEntity;
use App\Services\EntityContextService;
use Database\Factories\DepartmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Department extends Model
{
    use BelongsToEntity;

    /** @use HasFactory<DepartmentFactory> */
    use HasFactory;

    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'entity_id',
        'code',
        'name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['entity_id', 'code', 'name', 'description', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }

    /**
     * Return cached active departments as plain arrays.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function cachedActiveRows(): array
    {
        $activeEntityId = app(EntityContextService::class)->activeEntityId();
        $cacheKey = 'hris.active_departments_array.'.($activeEntityId ?? 'all');

        /** @var array<int, array<string, mixed>> */
        return Cache::remember(
            $cacheKey,
            300,
            fn (): array => static::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'entity_id', 'code', 'name'])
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
            $options[$row['id']] = (string) $row['name'];
        }

        return $options;
    }

    /**
     * Get cached options filtered by entity.
     *
     * @return array<int|string, string>
     */
    public static function cachedOptionsForEntity(?int $entityId): array
    {
        if (! $entityId) {
            return static::cachedOptions();
        }

        $cacheKey = 'hris.departments_options_entity.'.$entityId;

        return Cache::remember($cacheKey, 300, function () use ($entityId) {
            return static::withoutEntityScope()
                ->where('entity_id', $entityId)
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray();
        });
    }
}
