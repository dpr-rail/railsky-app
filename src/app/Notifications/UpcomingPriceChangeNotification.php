<?php

namespace App\Notifications;

use App\Models\PriceChange;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class UpcomingPriceChangeNotification extends Notification implements ShouldQueue
{
    use Queueable;

    protected PriceChange $priceChange;
    protected int $daysUntil;

    public function __construct(PriceChange $priceChange, int $daysUntil)
    {
        $this->priceChange = $priceChange;
        $this->daysUntil = $daysUntil;
    }

    public function via($notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail($notifiable): MailMessage
    {
        $item = $this->priceChange->billableItem;
        $effectiveDate = $this->priceChange->effective_date->format('d.m.Y');

        $changeDescription = match ($this->priceChange->change_type) {
            PriceChange::CHANGE_TYPE_PERCENTAGE => "{$this->priceChange->change_value}% increase",
            PriceChange::CHANGE_TYPE_FIXED_INCREASE => "€{$this->priceChange->change_value} increase",
            PriceChange::CHANGE_TYPE_FIXED_VALUE => "new price of €{$this->priceChange->new_price_monthly}/month",
            default => 'price adjustment',
        };

        $subject = "Price Change Notification: {$item->name}";

        $mail = (new MailMessage)
            ->subject($subject)
            ->greeting("Hello {$notifiable->name},")
            ->line("We wanted to inform you about an upcoming price change for **{$item->name}**.")
            ->line("**Effective Date:** {$effectiveDate} (in {$this->daysUntil} days)")
            ->line('')
            ->line('**Current Prices:**')
            ->line("- Monthly: €" . number_format($item->price_monthly, 2))
            ->line("- Yearly: €" . number_format($item->price_yearly, 2))
            ->line('')
            ->line('**New Prices (starting {effectiveDate}):**')
            ->line("- Monthly: €" . number_format($this->priceChange->new_price_monthly, 2))
            ->line("- Yearly: €" . number_format($this->priceChange->new_price_yearly, 2));

        if ($this->priceChange->reason) {
            $mail->line('')
                ->line('**Reason for Change:**')
                ->line($this->priceChange->reason);
        }

        $mail->line('')
            ->line('Your active subscriptions will be automatically renewed at the new prices after the effective date.')
            ->line('If you have any questions or concerns, please contact our support team.')
            ->action('View Marketplace', url('/admin/marketplace'))
            ->line('Thank you for being a valued customer!');

        return $mail;
    }

    public function toDatabase($notifiable): array
    {
        $item = $this->priceChange->billableItem;

        return [
            'title' => 'Upcoming Price Change',
            'message' => "Price for {$item->name} will change on {$this->priceChange->effective_date->format('d.m.Y')}",
            'price_change_id' => $this->priceChange->id,
            'billable_item_code' => $this->priceChange->billable_item_code,
            'billable_item_name' => $item->name,
            'effective_date' => $this->priceChange->effective_date->toDateString(),
            'days_until' => $this->daysUntil,
            'current_price_monthly' => $item->price_monthly,
            'current_price_yearly' => $item->price_yearly,
            'new_price_monthly' => $this->priceChange->new_price_monthly,
            'new_price_yearly' => $this->priceChange->new_price_yearly,
            'change_type' => $this->priceChange->change_type,
            'change_value' => $this->priceChange->change_value,
            'reason' => $this->priceChange->reason,
        ];
    }
}
