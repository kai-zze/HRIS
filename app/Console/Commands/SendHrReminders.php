<?php

namespace App\Console\Commands;

use App\Enums\RequestStatus;
use App\Enums\RoleName;
use App\Models\EmployeeDocument;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use App\Notifications\DailyHrDigestNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

class SendHrReminders extends Command
{
    protected $signature = 'hris:send-hr-reminders';

    protected $description = 'Send daily HR digest reminders for pending leave/overtime requests and expiring 201 documents';

    public function handle(): int
    {
        $hrUsers = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn (Builder $q): Builder => $q->whereIn('name', [
                RoleName::HrAdmin->value,
                RoleName::Owner->value,
            ]))
            ->with('entity:id,short_name')
            ->get();

        if ($hrUsers->isEmpty()) {
            $this->info('No active HR or Super Admin users found.');

            return self::SUCCESS;
        }

        $today = Carbon::today();
        $cutoff = $today->copy()->addDays(30);
        $sent = 0;

        foreach ($hrUsers as $user) {
            $entityId = $user->hasGroupWideAccess() ? null : $user->entity_id;

            $pendingLeaves = LeaveRequest::withoutGlobalScopes()
                ->whereIn('status', [RequestStatus::Pending, RequestStatus::ApprovedByManager])
                ->when($entityId, fn (Builder $q): Builder => $q->whereHas('employee', fn (Builder $eq): Builder => $eq->where('entity_id', $entityId)))
                ->count();

            $pendingOvertime = OvertimeRequest::withoutGlobalScopes()
                ->whereIn('status', [RequestStatus::Pending, RequestStatus::ApprovedByManager])
                ->when($entityId, fn (Builder $q): Builder => $q->whereHas('employee', fn (Builder $eq): Builder => $eq->where('entity_id', $entityId)))
                ->count();

            $expiringDocuments = EmployeeDocument::query()
                ->whereNotNull('expiry_date')
                ->whereDate('expiry_date', '<=', $cutoff)
                ->when($entityId, fn (Builder $q): Builder => $q->whereHas('employee', fn (Builder $eq): Builder => $eq->where('entity_id', $entityId)))
                ->count();

            if ($pendingLeaves === 0 && $pendingOvertime === 0 && $expiringDocuments === 0) {
                continue;
            }

            $scopeLabel = $entityId ? ($user->entity?->short_name ?? "Entity #{$entityId}") : 'All Operating Companies';

            Notification::send($user, new DailyHrDigestNotification(
                $pendingLeaves,
                $pendingOvertime,
                $expiringDocuments,
                $scopeLabel,
            ));

            $sent++;
        }

        $this->info("Sent {$sent} daily HR digest reminder(s).");

        return self::SUCCESS;
    }
}
