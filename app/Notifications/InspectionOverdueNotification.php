<?php

namespace App\Notifications;

use App\Models\InfInspectionExecution;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InspectionOverdueNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly InfInspectionExecution $execution
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $element = $this->execution->element;
        $event = $this->execution->inspectionEvent;
        $plannedDate = $this->execution->planned_date?->format('d.m.Y') ?? '—';
        $daysOverdue = $this->execution->days_overdue;

        return (new MailMessage)
            ->subject("⚠️ Überfällige Prüfung: {$element?->display_name}")
            ->greeting("Hallo {$notifiable->name},")
            ->line("Eine Prüfung ist seit {$daysOverdue} Tag(en) überfällig!")
            ->line("**Element:** {$element?->display_name}")
            ->line("**Prüfart:** {$event?->name}")
            ->line("**Fälligkeit war:** {$plannedDate}")
            ->action('Zur Prüfung', url('/admin/inf-inspection-executions'))
            ->line('Bitte führen Sie diese Prüfung umgehend durch.');
    }

    public function toDatabase(object $notifiable): array
    {
        $element = $this->execution->element;
        $event = $this->execution->inspectionEvent;

        return [
            'title' => "⚠️ Überfällige Prüfung: {$element?->display_name}",
            'message' => "Die Prüfung '{$event?->name}' ist seit {$this->execution->days_overdue} Tag(en) überfällig.",
            'type' => 'inspection_overdue',
            'data' => [
                'execution_id' => $this->execution->id,
                'element_id' => $this->execution->element_id,
                'element_name' => $element?->display_name,
                'event_name' => $event?->name,
                'planned_date' => $this->execution->planned_date?->toDateString(),
                'days_overdue' => $this->execution->days_overdue,
            ],
        ];
    }
}
