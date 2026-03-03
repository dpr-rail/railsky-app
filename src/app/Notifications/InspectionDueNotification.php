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
            ->subject("Prüfung fällig: {$element?->display_name} - {$event?->name}")
            ->greeting("Hallo {$notifiable->name},")
            ->line("Eine Prüfung ist in {$this->daysUntilDue} Tag(en) fällig.")
            ->line("**Element:** {$element?->display_name}")
            ->line("**Prüfart:** {$event?->name}")
            ->line("**Geplantes Datum:** {$plannedDate}")
            ->action('Zur Prüfung', url('/admin/inf-inspection-executions'))
            ->line('Bitte stellen Sie sicher, dass die Prüfung rechtzeitig durchgeführt wird.');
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
