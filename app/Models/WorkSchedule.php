<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEntity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkSchedule extends Model
{
    use BelongsToEntity;
    use SoftDeletes;

    protected $fillable = [
        'entity_id',
        'name',
        'time_in',
        'time_out',
        'break_minutes',
        'grace_period_minutes',
        'working_days',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'working_days' => 'array',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'break_minutes' => 'integer',
            'grace_period_minutes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (WorkSchedule $schedule): void {
            if (! $schedule->is_default || ! $schedule->entity_id) {
                return;
            }

            static::withoutGlobalScopes()
                ->where('entity_id', $schedule->entity_id)
                ->when($schedule->exists, fn ($query) => $query->whereKeyNot($schedule->getKey()))
                ->where('is_default', true)
                ->update(['is_default' => false]);
        });
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }
}
