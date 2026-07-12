<?php

namespace App\Notifications;

use App\Models\InfInspectionExecution;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InspectionDueNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly InfInspectionExecution $execution,
        private readonly int $daysUntilDue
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

        return (new MailMessage)
            ->subject(__('railsky.mail.inspection_due.subject', ['element' => $element?->display_name, 'event' => $event?->name]))
            ->greeting("Hallo {$notifiable->name},")
            ->line(__('railsky.mail.inspection_due.intro', ['days' => $this->daysUntilDue]))
            ->line(__('railsky.mail.inspection.element_line', ['element' => $element?->display_name]))
            ->line(__('railsky.mail.inspection.type_line', ['event' => $event?->name]))
            ->line(__('railsky.mail.inspection_due.planned_date_line', ['date' => $plannedDate]))
            ->action('Zur Prüfung', url('/inf-inspection-executions'))
            ->line(__('railsky.mail.inspection_due.footer'));
    }

    public function toDatabase(object $notifiable): array
    {
        $element = $this->execution->element;
        $event = $this->execution->inspectionEvent;

        return [
            'title' => "Prüfung fällig: {$element?->display_name}",
            'message' => "Die Prüfung '{$event?->name}' ist in {$this->daysUntilDue} Tag(en) fällig.",
            'type' => 'inspection_due',
            'data' => [
                'execution_id' => $this->execution->id,
                'element_id' => $this->execution->element_id,
                'element_name' => $element?->display_name,
                'event_name' => $event?->name,
                'planned_date' => $this->execution->planned_date?->toDateString(),
                'days_until_due' => $this->daysUntilDue,
            ],
        ];
    }
}
