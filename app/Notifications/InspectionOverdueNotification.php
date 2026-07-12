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
            ->subject(__('railsky.mail.inspection_overdue.subject', ['element' => $element?->display_name]))
            ->greeting("Hallo {$notifiable->name},")
            ->line(__('railsky.mail.inspection_overdue.intro', ['days' => $daysOverdue]))
            ->line(__('railsky.mail.inspection.element_line', ['element' => $element?->display_name]))
            ->line(__('railsky.mail.inspection.type_line', ['event' => $event?->name]))
            ->line(__('railsky.mail.inspection_overdue.due_date_line', ['date' => $plannedDate]))
            ->action('Zur Prüfung', url('/inf-inspection-executions'))
            ->line(__('railsky.mail.inspection_overdue.footer'));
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
