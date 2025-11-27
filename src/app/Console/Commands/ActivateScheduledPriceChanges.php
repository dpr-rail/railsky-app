<?php

namespace App\Console\Commands;

use App\Models\PriceChange;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ActivateScheduledPriceChanges extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'prices:activate-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Activate scheduled price changes that have reached their effective date';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Checking for price changes that need to be activated...');

        // Find all scheduled price changes where effective date has passed
        $priceChanges = PriceChange::where('status', PriceChange::STATUS_SCHEDULED)
            ->where('effective_date', '<=', now())
            ->get();

        if ($priceChanges->isEmpty()) {
            $this->info('No price changes to activate.');

            return 0;
        }

        $this->info("Found {$priceChanges->count()} price change(s) to activate.");

        foreach ($priceChanges as $priceChange) {
            try {
                $itemName = $priceChange->billableItem->name ?? $priceChange->billable_item_code;

                $priceChange->activate();

                Log::info('Price change activated', [
                    'price_change_id' => $priceChange->id,
                    'billable_item_code' => $priceChange->billable_item_code,
                    'effective_date' => $priceChange->effective_date->toDateString(),
                    'new_price_monthly' => $priceChange->new_price_monthly,
                    'new_price_yearly' => $priceChange->new_price_yearly,
                ]);

                $this->line("  ✓ Activated price change for {$itemName}");
                $this->line("    New prices: €{$priceChange->new_price_monthly}/month, €{$priceChange->new_price_yearly}/year");

            } catch (\Exception $e) {
                Log::error('Failed to activate price change', [
                    'price_change_id' => $priceChange->id,
                    'error' => $e->getMessage(),
                ]);

                $this->error("  ✗ Failed to activate price change ID {$priceChange->id}: {$e->getMessage()}");
            }
        }

        $this->info('Price change activation completed!');

        return 0;
    }
}
