<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEntity;
use App\Services\EntityContextService;
use Database\Factories\PositionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Position extends Model
{
    use BelongsToEntity;

    /** @use HasFactory<PositionFactory> */
    use HasFactory;

    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'entity_id',
        'department_id',
        'code',
        'title',
        'job_grade',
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
            ->logOnly(['entity_id', 'department_id', 'code', 'title', 'job_grade', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    /**
     * Return cached active positions as plain arrays.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function cachedActiveRows(): array
    {
        $activeEntityId = app(EntityContextService::class)->activeEntityId();
        $cacheKey = 'hris.active_positions_array.'.($activeEntityId ?? 'all');

        /** @var array<int, array<string, mixed>> */
        return Cache::remember(
            $cacheKey,
            300,
            fn (): array => static::query()
                ->where('is_active', true)
                ->orderBy('title')
                ->get(['id', 'entity_id', 'department_id', 'code', 'title'])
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
            $options[$row['id']] = (string) $row['title'];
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

        $cacheKey = 'hris.positions_options_entity.'.$entityId;

        return Cache::remember($cacheKey, 300, function () use ($entityId) {
            return static::withoutEntityScope()
                ->where('entity_id', $entityId)
                ->where('is_active', true)
                ->orderBy('title')
                ->pluck('title', 'id')
                ->toArray();
        });
    }

    /**
     * Get cached options filtered by department.
     *
     * @return array<int|string, string>
     */
    public static function cachedOptionsForDepartment(?int $departmentId): array
    {
        if (! $departmentId) {
            return static::cachedOptions();
        }

        $cacheKey = 'hris.positions_options_dept.'.$departmentId;

        return Cache::remember($cacheKey, 300, function () use ($departmentId) {
            return static::withoutEntityScope()
                ->where('department_id', $departmentId)
                ->where('is_active', true)
                ->orderBy('title')
                ->pluck('title', 'id')
                ->toArray();
        });
    }
}
