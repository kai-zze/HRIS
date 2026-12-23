<?php

namespace App\Models;

use App\Enums\CivilStatus;
use App\Enums\EmploymentStatus;
use App\Enums\Gender;
use App\Enums\RoleName;
use App\Models\Concerns\BelongsToEntity;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Employee extends Model implements HasMedia
{
    use BelongsToEntity;
    use HasFactory;
    use InteractsWithMedia;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'entity_id',
        'employee_number',
        'qr_token',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'birthdate',
        'sex',
        'civil_status',
        'email',
        'contact_number',
        'residential_address',
        'permanent_address',
        'photo_path',
        'signature_path',
        'tin',
        'sss_number',
        'philhealth_number',
        'pagibig_number',
        'bank_account_number',
        'bank_name',
        'department_id',
        'position_id',
        'work_schedule_id',
        'supervisor_id',
        'employment_status',
        'date_hired',
        'regularization_date',
        'work_schedule',
        'basic_salary',
        'separation_date',
        'separation_type',
        'separation_reason',
        'clearance_completed',
        'final_pay_status',
    ];

    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'date_hired' => 'date',
            'regularization_date' => 'date',
            'separation_date' => 'date',
            'sex' => Gender::class,
            'civil_status' => CivilStatus::class,
            'employment_status' => EmploymentStatus::class,
            'tin' => 'encrypted',
            'sss_number' => 'encrypted',
            'philhealth_number' => 'encrypted',
            'pagibig_number' => 'encrypted',
            'bank_account_number' => 'encrypted',
            'basic_salary' => 'decimal:2',
            'clearance_completed' => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'entity_id',
                'employee_number',
                'first_name',
                'last_name',
                'department_id',
                'position_id',
                'employment_status',
                'date_hired',
                'basic_salary',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('avatar')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->registerMediaConversions(function (Media $media): void {
                $this->addMediaConversion('optimized')
                    ->performOnCollections('avatar')
                    ->nonQueued()
                    ->optimize()
                    ->format('webp')
                    ->quality(90);
            });

        $this->addMediaCollection('documents');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withDefault();
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class)->withDefault();
    }

    public function position(): BelongsTo
    {
        return $this->belongsTo(Position::class)->withDefault();
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class)->withDefault();
    }

    public function scheduleAssignments(): HasMany
    {
        return $this->hasMany(EmployeeScheduleAssignment::class)
            ->orderByDesc('effective_from')
            ->orderByDesc('id');
    }

    /**
     * Resolve the applicable WorkSchedule for a given calendar date,
     * preferring any advance/date-effective assignment before falling back
     * to the employee's base schedule or the entity default.
     */
    public function resolveScheduleForDate(CarbonInterface $date): ?WorkSchedule
    {
        $dateString = $date->toDateString();

        if ($this->relationLoaded('scheduleAssignments')) {
            $assignment = $this->scheduleAssignments->first(function (EmployeeScheduleAssignment $item) use ($dateString): bool {
                $from = $item->effective_from->toDateString();
                $until = $item->effective_until?->toDateString();

                return $from <= $dateString && ($until === null || $until >= $dateString);
            });
        } else {
            $assignment = $this->scheduleAssignments()
                ->with('workSchedule')
                ->whereDate('effective_from', '<=', $dateString)
                ->where(function ($query) use ($dateString): void {
                    $query->whereNull('effective_until')
                        ->orWhereDate('effective_until', '>=', $dateString);
                })
                ->first();
        }

        if ($assignment?->workSchedule) {
            return $assignment->workSchedule;
        }

        if ($this->work_schedule_id && $this->workSchedule?->exists) {
            return $this->workSchedule;
        }

        return Cache::memo()->remember(
            "hris.entity_default_schedule.{$this->entity_id}",
            300,
            fn (): ?WorkSchedule => WorkSchedule::withoutGlobalScopes()
                ->where('entity_id', $this->entity_id)
                ->where('is_default', true)
                ->first()
                ?? WorkSchedule::withoutGlobalScopes()
                    ->where('entity_id', $this->entity_id)
                    ->first()
        );
    }

    public function salaryStructure(): HasOne
    {
        return $this->hasOne(SalaryStructure::class);
    }

    public function salaryAllowances(): HasMany
    {
        return $this->hasMany(SalaryAllowance::class);
    }

    public function salaryDeductions(): HasMany
    {
        return $this->hasMany(SalaryDeduction::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(EmployeeLoan::class);
    }

    public function payrollItems(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function thirteenthMonthRecords(): HasMany
    {
        return $this->hasMany(ThirteenthMonthRecord::class);
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'supervisor_id')->withDefault();
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(Employee::class, 'supervisor_id');
    }

    public function emergencyContacts(): HasMany
    {
        return $this->hasMany(EmergencyContact::class);
    }

    public function idIssuances(): HasMany
    {
        return $this->hasMany(EmployeeIdIssuance::class)->latest('id');
    }

    public function activeIdIssuance(): HasOne
    {
        return $this->hasOne(EmployeeIdIssuance::class)->active()->latestOfMany();
    }

    public function dependents(): HasMany
    {
        return $this->hasMany(Dependent::class);
    }

    public function educationRecords(): HasMany
    {
        return $this->hasMany(EducationRecord::class);
    }

    public function workHistories(): HasMany
    {
        return $this->hasMany(WorkHistory::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(EmployeeMovement::class)->orderByDesc('effective_date');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(EmployeeDocument::class)->orderByDesc('created_at');
    }

    public function getFullNameAttribute(): string
    {
        return trim((string) preg_replace('/\s+/', ' ', "{$this->first_name} {$this->middle_name} {$this->last_name} {$this->suffix}"));
    }

    public function getCardDisplayNameAttribute(): string
    {
        $middleInitial = filled($this->middle_name)
            ? Str::upper(mb_substr(trim((string) $this->middle_name), 0, 1)).'.'
            : '';

        return trim((string) preg_replace('/\s+/', ' ', "{$this->first_name} {$middleInitial} {$this->last_name} {$this->suffix}"));
    }

    public function getMaskedTinAttribute(): string
    {
        return Entity::maskIdentifier($this->tin);
    }

    public function getMaskedSssAttribute(): string
    {
        return Entity::maskIdentifier($this->sss_number);
    }

    public function getMaskedPhilhealthAttribute(): string
    {
        return Entity::maskIdentifier($this->philhealth_number);
    }

    public function getMaskedPagibigAttribute(): string
    {
        return Entity::maskIdentifier($this->pagibig_number);
    }

    public function getMaskedBankAccountAttribute(): string
    {
        return Entity::maskIdentifier($this->bank_account_number);
    }

    /**
     * Auto-generate sequential employee number per entity (e.g. 2026-KM100-0001)
     */
    public static function generateEmployeeNumber(int $entityId): string
    {
        return DB::transaction(function () use ($entityId) {
            // Serialize concurrent generation for the same entity.
            $entity = Entity::query()->lockForUpdate()->find($entityId);
            $prefix = $entity ? $entity->code : 'EMP';
            $year = date('Y');

            $latest = static::withoutGlobalScopes()
                ->where('entity_id', $entityId)
                ->where('employee_number', 'LIKE', "{$year}-{$prefix}-%")
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $sequence = 1;
            if ($latest) {
                $parts = explode('-', $latest->employee_number);
                $lastSeq = (int) end($parts);
                $sequence = $lastSeq + 1;
            }

            return sprintf('%s-%s-%04d', $year, $prefix, $sequence);
        });
    }

    /**
     * Scope to filter active (non-separated) employees
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('employment_status', [
            EmploymentStatus::Probationary->value,
            EmploymentStatus::Regular->value,
            EmploymentStatus::Contractual->value,
            EmploymentStatus::PartTime->value,
        ]);
    }

    /**
     * Scope to filter employees by entity
     */
    public function scopeForEntity(Builder $query, int $entityId): Builder
    {
        return $query->where('entity_id', $entityId);
    }

    /**
     * Scope to filter employees by department
     */
    public function scopeInDepartment(Builder $query, int $departmentId): Builder
    {
        return $query->where('department_id', $departmentId);
    }

    /**
     * Scope to filter employees by position
     */
    public function scopeInPosition(Builder $query, int $positionId): Builder
    {
        return $query->where('position_id', $positionId);
    }

    /**
     * Scope for employees with a specific supervisor
     */
    public function scopeSupervisedBy(Builder $query, int $supervisorId): Builder
    {
        return $query->where('supervisor_id', $supervisorId);
    }

    /**
     * Scope for employees hired within a date range
     */
    public function scopeHiredBetween(Builder $query, string $startDate, string $endDate): Builder
    {
        return $query->whereBetween('date_hired', [$startDate, $endDate]);
    }

    /**
     * Scope for search by name or employee number
     */
    public function scopeSearch(Builder $query, string $search): Builder
    {
        return $query->where(function ($q) use ($search): void {
            $q->where('employee_number', 'LIKE', "%{$search}%")
                ->orWhere('first_name', 'LIKE', "%{$search}%")
                ->orWhere('last_name', 'LIKE', "%{$search}%")
                ->orWhere('email', 'LIKE', "%{$search}%");
        });
    }

    /**
     * Scope for employees with upcoming regularization
     */
    public function scopeRegularizingSoon(Builder $query, int $days = 30): Builder
    {
        return $query->whereNotNull('regularization_date')
            ->where('regularization_date', '<=', now()->addDays($days))
            ->where('regularization_date', '>=', now());
    }

    /**
     * Provision a linked Employee Portal user account in a single transaction.
     */
    public function provisionPortalAccount(string $email, string $plainPassword): User
    {
        return DB::transaction(function () use ($email, $plainPassword): User {
            $user = User::query()->create([
                'entity_id' => $this->entity_id,
                'name' => $this->full_name,
                'email' => $email,
                'password' => Hash::make($plainPassword),
                'is_active' => true,
            ]);

            $user->forceFill(['email_verified_at' => now()])->save();
            $user->syncRoles([RoleName::Employee->value]);

            $this->forceFill([
                'user_id' => $user->id,
                'email' => $this->email ?: $email,
            ])->save();

            return $user;
        });
    }

    protected static function booted(): void
    {
        static::creating(function (Employee $employee): void {
            if (blank($employee->qr_token)) {
                $employee->qr_token = 'KM100-'.Str::upper(Str::random(24));
            }
        });
    }

    /**
     * Return the signed/random token encoded inside QR ID badges (never guessable).
     */
    public function getQrPayload(): string
    {
        if (blank($this->qr_token)) {
            $this->forceFill([
                'qr_token' => 'KM100-'.Str::upper(Str::random(24)),
            ])->saveQuietly();
        }

        return (string) $this->qr_token;
    }
}
