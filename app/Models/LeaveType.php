<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEntity;
use App\Services\EntityContextService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

class LeaveType extends Model
{
    use BelongsToEntity;

    public function includesGlobalEntityRecords(): bool
    {
        return true;
    }

    protected $fillable = [
        'entity_id',
        'code',
        'name',
        'description',
        'default_credit_days',
        'is_paid',
        'is_convertible_to_cash',
        'requires_medical_certificate',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_paid' => 'boolean',
            'is_convertible_to_cash' => 'boolean',
            'requires_medical_certificate' => 'boolean',
            'is_active' => 'boolean',
            'default_credit_days' => 'integer',
        ];
    }

    public function leaveCredits(): HasMany
    {
        return $this->hasMany(LeaveCredit::class);
    }

    public function leaveRequests(): HasMany
    {
        return $this->hasMany(LeaveRequest::class);
    }

    /**
     * Return cached active leave types as plain arrays.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function cachedActiveRows(): array
    {
        $activeEntityId = app(EntityContextService::class)->activeEntityId();
        $cacheKey = 'hris.active_leave_types_array.'.($activeEntityId ?? 'all');

        /** @var array<int, array<string, mixed>> */
        return Cache::remember(
            $cacheKey,
            300,
            fn (): array => static::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'entity_id', 'code', 'name', 'default_credit_days', 'is_paid'])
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

        $cacheKey = 'hris.leave_types_options_entity.'.$entityId;

        return Cache::remember($cacheKey, 300, function () use ($entityId) {
            return static::withoutEntityScope()
                ->where(function ($query) use ($entityId): void {
                    $query->whereNull('entity_id')->orWhere('entity_id', $entityId);
                })
                ->where('is_active', true)
                ->orderBy('name')
                ->pluck('name', 'id')
                ->toArray();
        });
    }
}
