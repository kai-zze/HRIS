<?php

namespace App\Models;

use App\Enums\RoleName;
use App\Services\EmployeeIdCardService;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use LogsActivity;
    use Notifiable;
    use SoftDeletes;

    protected ?Employee $resolvedEmployeeProfile = null;

    protected bool $employeeProfileChecked = false;

    protected $fillable = [
        'entity_id',
        'name',
        'email',
        'avatar_path',
        'password',
        'is_active',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['entity_id', 'name', 'email', 'is_active'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function entity(): BelongsTo
    {
        return $this->belongsTo(Entity::class);
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    /**
     * Resolve the employee profile linked to this account, falling back to email.
     */
    public function employeeProfile(): ?Employee
    {
        if ($this->employeeProfileChecked) {
            return $this->resolvedEmployeeProfile;
        }

        $profile = $this->employee()->with(['entity', 'department', 'position'])->first()
            ?? Employee::withoutGlobalScopes()
                ->with(['entity', 'department', 'position'])
                ->where('email', $this->email)
                ->when($this->entity_id !== null, fn ($query) => $query->where('entity_id', $this->entity_id))
                ->first();

        $this->resolvedEmployeeProfile = $profile;
        $this->employeeProfileChecked = true;

        return $profile;
    }

    public function getFilamentAvatarUrl(): ?string
    {
        if (filled($this->avatar_path) && Storage::disk('public')->exists($this->avatar_path)) {
            return asset('storage/'.$this->avatar_path);
        }

        $employee = $this->employeeProfile();

        if (! $employee) {
            return null;
        }

        return app(EmployeeIdCardService::class)->photoUrl($employee);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($panel->getId() === 'admin') {
            return $this->hasAnyRole([
                RoleName::SuperAdmin->value,
                RoleName::Owner->value,
                RoleName::HrAdmin->value,
                RoleName::AttendanceKiosk->value,
            ]);
        }

        if ($panel->getId() === 'portal') {
            if ($this->hasRole(RoleName::Employee->value)) {
                return true;
            }

            return $this->employeeProfile() !== null;
        }

        return true;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(RoleName::SuperAdmin->value);
    }

    public function isOwner(): bool
    {
        return $this->hasRole(RoleName::Owner->value);
    }

    public function hasGroupWideAccess(): bool
    {
        if ($this->hasAnyRole([
            RoleName::SuperAdmin->value,
            RoleName::Owner->value,
        ])) {
            return true;
        }

        return $this->hasRole(RoleName::HrAdmin->value) && $this->entity_id === null;
    }

    public function canAccessEntity(?int $entityId): bool
    {
        return $this->hasGroupWideAccess()
            || ($entityId !== null && $this->entity_id === $entityId);
    }
}
