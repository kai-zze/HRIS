<?php

namespace App\Models;

use App\Models\Concerns\BelongsToEntity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ThirteenthMonthRecord extends Model
{
    use BelongsToEntity;
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'entity_id',
        'employee_id',
        'year',
        'total_basic_pay_earned',
        'months_worked',
        'thirteenth_month_pay',
        'tax_exempt_amount',
        'taxable_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'total_basic_pay_earned' => 'decimal:2',
            'months_worked' => 'decimal:2',
            'thirteenth_month_pay' => 'decimal:2',
            'tax_exempt_amount' => 'decimal:2',
            'taxable_amount' => 'decimal:2',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['entity_id', 'employee_id', 'year', 'total_basic_pay_earned', 'thirteenth_month_pay', 'status'])
            ->logOnlyDirty();
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
