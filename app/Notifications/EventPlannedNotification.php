<?php

namespace App\Notifications;

use App\Models\Employee;
use App\Models\EmployeeMonitoringEventExecution;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventPlannedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public EmployeeMonitoringEventExecution $execution,
        public Employee $planner,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('railsky.mail.event_planned.subject'))
            ->line(__('railsky.mail.event_planned.intro'))
            ->line(__('railsky.mail.event_planned.event_line', ['name' => $this->execution->monitoringEvent->name]))
            ->line(__('railsky.mail.event_planned.event_type_line', ['type' => $this->execution->monitoringEvent->monitoringEventType->name]))
            ->line(__('railsky.mail.event_planned.planned_for_line', ['date' => $this->execution->planned_date->format('d.m.Y H:i')]))
            ->line(__('railsky.mail.event_planned.planned_by_line', ['planner' => $this->planner->full_name]))
            ->when($this->execution->notes, function ($mail) {
                return $mail->line(__('railsky.mail.event_planned.notes_line', ['notes' => $this->execution->notes]));
            })
            ->action('Event ansehen', url('/'))
            ->line(__('railsky.mail.event_planned.confirm_line'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'execution_id' => $this->execution->id,
            'monitoring_event_id' => $this->execution->monitoring_event_id,
            'monitoring_event_name' => $this->execution->monitoringEvent->name,
            'event_type' => $this->execution->monitoringEvent->monitoringEventType->name,
            'planned_date' => $this->execution->planned_date->toIso8601String(),
            'planner_id' => $this->planner->id,
            'planner_name' => $this->planner->full_name,
            'notes' => $this->execution->notes,
        ];
    }

    /**
     * Get the database representation of the notification (for mobile app).
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => 'Neues Event geplant',
            'message' => "{$this->execution->monitoringEvent->name} wurde für {$this->execution->planned_date->format('d.m.Y')} geplant",
            'type' => 'event_planned',
            'data' => $this->toArray($notifiable),
        ];
    }
}
