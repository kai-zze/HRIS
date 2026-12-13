<?php

namespace App\Models;

use App\Enums\IdCardType;
use App\Enums\IdIssuanceStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class EmployeeIdIssuance extends Model
{
    use LogsActivity;

    protected $fillable = [
        'employee_id',
        'issued_by_id',
        'card_type',
        'status',
        'serial_number',
        'verification_token',
        'issued_at',
        'expires_at',
        'revoked_at',
        'revocation_reason',
        'notes',
        'print_count',
        'last_printed_at',
    ];

    protected function casts(): array
    {
        return [
            'card_type' => IdCardType::class,
            'status' => IdIssuanceStatus::class,
            'issued_at' => 'datetime',
            'expires_at' => 'date',
            'revoked_at' => 'datetime',
            'last_printed_at' => 'datetime',
            'print_count' => 'integer',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'employee_id',
                'card_type',
                'status',
                'serial_number',
                'issued_at',
                'expires_at',
                'revoked_at',
                'revocation_reason',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_id');
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->copy()->endOfDay()->isPast();
    }

    public function isActive(): bool
    {
        return $this->status === IdIssuanceStatus::Active && ! $this->isExpired();
    }

    public function verificationUrl(): string
    {
        return route('public.id.verify', ['token' => $this->verification_token]);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query
            ->where('status', IdIssuanceStatus::Active->value)
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')
                    ->orWhereDate('expires_at', '>=', today()->toDateString());
            });
    }
}
