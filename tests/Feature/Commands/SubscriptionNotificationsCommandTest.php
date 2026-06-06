<?php

use App\Models\SubscriptionItem;
use App\Notifications\SubscriptionExpiryNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->tenant = createTenant();
    $this->user = createUser(['tenant_id' => $this->tenant->id]);
    $this->actingAs($this->user);
});

it('sends notification when subscription expires within 60 days', function () {
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addDays(45),
    ]);

    $this->artisan('subscriptions:notify-expiring', ['--days' => 60])
        ->assertExitCode(0);

    Notification::assertSentTo(
        $this->user,
        SubscriptionExpiryNotification::class
    );
});

it('sends notification when subscription expires within 30 days', function () {
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addDays(20),
    ]);

    $this->artisan('subscriptions:notify-expiring', ['--days' => 30])
        ->assertExitCode(0);

    Notification::assertSentTo(
        $this->user,
        SubscriptionExpiryNotification::class
    );
});

it('sends notification when subscription expires within 7 days', function () {
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addDays(5),
    ]);

    $this->artisan('subscriptions:notify-expiring', ['--days' => 7])
        ->assertExitCode(0);

    Notification::assertSentTo(
        $this->user,
        SubscriptionExpiryNotification::class
    );
});

it('does not send notification for subscription expiring outside the window', function () {
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addDays(90),
    ]);

    $this->artisan('subscriptions:notify-expiring', ['--days' => 30])
        ->assertExitCode(0);

    Notification::assertNothingSent();
});

it('does not send notification for already expired subscriptions', function () {
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'status' => SubscriptionItem::STATUS_EXPIRED,
        'subscription_end' => now()->subDays(5),
    ]);

    $this->artisan('subscriptions:notify-expiring', ['--days' => 30])
        ->assertExitCode(0);

    Notification::assertNothingSent();
});

it('uses default 30 day window when no option provided', function () {
    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addDays(15),
    ]);

    $this->artisan('subscriptions:notify-expiring')
        ->assertExitCode(0);

    Notification::assertSentTo(
        $this->user,
        SubscriptionExpiryNotification::class
    );
});

it('notifies all users of tenant when subscription expires within window', function () {
    $secondUser = createUser(['tenant_id' => $this->tenant->id]);

    SubscriptionItem::factory()->create([
        'tenant_id' => $this->tenant->id,
        'status' => SubscriptionItem::STATUS_ACTIVE,
        'subscription_end' => now()->addDays(25),
    ]);

    $this->artisan('subscriptions:notify-expiring', ['--days' => 30])
        ->assertExitCode(0);

    Notification::assertSentTo($this->user, SubscriptionExpiryNotification::class);
    Notification::assertSentTo($secondUser, SubscriptionExpiryNotification::class);
});
