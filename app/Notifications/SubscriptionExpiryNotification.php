<?php

namespace App\Notifications;

use App\Models\SubscriptionItem;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionExpiryNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected SubscriptionItem $subscription,
        protected int $daysUntil
    ) {}

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $expiryDate = $this->subscription->subscription_end->format('d.m.Y');
        $itemName = $this->subscription->item_name;

        $urgency = $this->daysUntil <= 7 ? '⚠️ Dringende Erinnerung' : 'Erinnerung';
        $subject = "{$urgency}: {$itemName} läuft in {$this->daysUntil} Tagen ab";

        return (new MailMessage)
            ->subject($subject)
            ->greeting("Hallo {$notifiable->name},")
            ->line("Ihre Subscription für **{$itemName}** läuft am **{$expiryDate}** ab (in {$this->daysUntil} Tagen).")
            ->line('')
            ->line('**Was passiert nach dem Ablauf?**')
            ->line('- **0–30 Tage nach Ablauf:** Nur-Lesezugriff (keine Schreiboperationen)')
            ->line('- **30–120 Tage:** Vollständige Deaktivierung')
            ->line('- **Ab 120 Tage:** Nur noch Datenlöschung möglich')
            ->line('')
            ->line('Um einen unterbrechungsfreien Zugang zu gewährleisten, erneuern Sie Ihre Subscription rechtzeitig.')
            ->action('Jetzt verlängern', url('/admin/marketplace'))
            ->line('Bei Fragen wenden Sie sich bitte an unseren Support.')
            ->salutation('Ihr RailSky Team');
    }

    public function toDatabase($notifiable): array
    {
        return [
            'type' => 'subscription_expiry',
            'title' => "Subscription läuft ab: {$this->subscription->item_name}",
            'message' => "Ihre Subscription für {$this->subscription->item_name} läuft in {$this->daysUntil} Tagen ab ({$this->subscription->subscription_end->format('d.m.Y')}).",
            'subscription_item_id' => $this->subscription->id,
            'item_code' => $this->subscription->item_code,
            'item_name' => $this->subscription->item_name,
            'expiry_date' => $this->subscription->subscription_end->toDateString(),
            'days_until' => $this->daysUntil,
        ];
    }
}
