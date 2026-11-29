<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEntity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PayrollRun extends Model
{
    use BelongsToEntity;
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'entity_id',
        'name',
        'cutoff_start',
        'cutoff_end',
        'payout_date',
        'period_type',
        'year',
        'month',
        'status',
        'total_gross',
        'total_deductions',
        'total_net',
        'total_employees',
        'loans_amortized',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'cutoff_start' => 'date',
            'cutoff_end' => 'date',
            'payout_date' => 'date',
            'approved_at' => 'datetime',
            'total_gross' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'total_net' => 'decimal:2',
            'total_employees' => 'integer',
            'loans_amortized' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['entity_id', 'name', 'status', 'total_gross', 'total_deductions', 'total_net', 'total_employees', 'loans_amortized', 'approved_by', 'approved_at'])
            ->logOnlyDirty();
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }
}
