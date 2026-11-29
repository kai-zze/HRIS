<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SalaryStructure extends Model
{
    use HasFactory;
    use LogsActivity;

    protected $fillable = [
        'employee_id',
        'basic_salary',
        'pay_frequency',
        'payment_method',
        'bank_name',
        'bank_account_number',
        'is_minimum_wage_earner',
        'daily_rate',
        'hourly_rate',
        'effective_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'basic_salary' => 'decimal:2',
            'daily_rate' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'is_minimum_wage_earner' => 'boolean',
            'is_active' => 'boolean',
            'effective_date' => 'date',
            'bank_account_number' => 'encrypted',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['employee_id', 'basic_salary', 'pay_frequency', 'payment_method', 'bank_name', 'is_minimum_wage_earner', 'is_active', 'effective_date'])
            ->logOnlyDirty();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
