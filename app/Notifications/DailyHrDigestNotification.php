<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DailyHrDigestNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $pendingLeaves,
        public int $pendingOvertime,
        public int $expiringDocuments,
        public string $scopeLabel = 'All Operating Companies',
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Daily HR Action Digest ({$this->scopeLabel})")
            ->greeting('Good morning,')
            ->line("Here is your daily HR action summary for {$this->scopeLabel}:")
            ->line("• Pending Leave Requests: {$this->pendingLeaves}")
            ->line("• Pending Overtime Requests: {$this->pendingOvertime}")
            ->line("• 201 Documents Expiring (Next 30 Days): {$this->expiringDocuments}")
            ->action('Open HR Workspace', url('/admin'));
    }
}
