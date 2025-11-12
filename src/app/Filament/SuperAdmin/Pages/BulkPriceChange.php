<?php

namespace App\Filament\SuperAdmin\Pages;

use App\Models\BillableItem;
use App\Models\PriceChange;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class BulkPriceChange extends Page implements HasForms
{
    use InteractsWithForms;

    protected string $view = 'filament.super-admin.pages.bulk-price-change';

    protected static ?string $navigationLabel = 'Bulk Price Changes';

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-arrows-up-down';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Billing';
    }

    protected static ?int $navigationSort = 4;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema($this->getFormSchema())
            ->statePath('data');
    }

    protected function getFormSchema(): array
    {
        return [
            Section::make('Select Items')
                ->description('Select multiple items to apply the same price change')
                ->schema([
                    Forms\Components\CheckboxList::make('billable_item_codes')
                        ->label('Billable Items')
                        ->required()
                        ->options(BillableItem::all()->mapWithKeys(function ($item) {
                            return [
                                $item->code => sprintf(
                                    '%s - %s (Current: €%s/mo, €%s/yr)',
                                    $item->item_type,
                                    $item->name,
                                    number_format($item->price_monthly, 2),
                                    number_format($item->price_yearly, 2)
                                )
                            ];
                        }))
                        ->columns(2)
                        ->searchable()
                        ->bulkToggleable(),
                ]),

            Section::make('Price Change Settings')
                ->description('These settings will be applied to all selected items')
                ->schema([
                    Forms\Components\DatePicker::make('effective_date')
                        ->label('Effective Date')
                        ->required()
                        ->minDate(now())
                        ->helperText('The date when these price changes become effective'),

                    Forms\Components\Select::make('change_type')
                        ->label('Change Type')
                        ->required()
                        ->options([
                            PriceChange::CHANGE_TYPE_PERCENTAGE => 'Percentage Increase',
                            PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'Fixed Amount Increase',
                            PriceChange::CHANGE_TYPE_FIXED_VALUE => 'Set to Fixed Value',
                        ])
                        ->reactive()
                        ->helperText(fn ($get) => match ($get('change_type')) {
                            PriceChange::CHANGE_TYPE_PERCENTAGE => 'All selected items will increase by the same percentage',
                            PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'All selected items will increase by the same fixed amount',
                            PriceChange::CHANGE_TYPE_FIXED_VALUE => 'Warning: This will set ALL items to the same price!',
                            default => '',
                        }),

                    Forms\Components\TextInput::make('change_value')
                        ->label('Change Value')
                        ->required()
                        ->numeric()
                        ->step(0.01)
                        ->helperText(fn ($get) => match ($get('change_type')) {
                            PriceChange::CHANGE_TYPE_PERCENTAGE => 'Enter percentage (e.g., 5 for 5% increase)',
                            PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'Enter amount to add (e.g., 10 for +€10)',
                            PriceChange::CHANGE_TYPE_FIXED_VALUE => 'Enter new monthly price (yearly is 12x)',
                            default => '',
                        }),

                    Forms\Components\Textarea::make('reason')
                        ->label('Reason / Notes')
                        ->rows(3)
                        ->helperText('This reason will be applied to all selected price changes'),
                ])
                ->columns(2),

            Section::make('Preview')
                ->description('Preview of price changes (will be calculated when you submit)')
                ->schema([
                    Forms\Components\Placeholder::make('preview')
                        ->label('')
                        ->content(function ($get) {
                            $codes = $get('billable_item_codes') ?? [];
                            $changeType = $get('change_type');
                            $changeValue = $get('change_value');

                            if (empty($codes) || !$changeType || !$changeValue) {
                                return 'Fill in the form to see preview';
                            }

                            $items = BillableItem::whereIn('code', $codes)->get();
                            $preview = "Price changes for " . count($items) . " item(s):\n\n";

                            foreach ($items as $item) {
                                $newMonthly = 0;
                                $newYearly = 0;

                                switch ($changeType) {
                                    case PriceChange::CHANGE_TYPE_PERCENTAGE:
                                        $multiplier = 1 + ($changeValue / 100);
                                        $newMonthly = round($item->price_monthly * $multiplier, 2);
                                        $newYearly = round($item->price_yearly * $multiplier, 2);
                                        break;
                                    case PriceChange::CHANGE_TYPE_FIXED_INCREASE:
                                        $newMonthly = $item->price_monthly + $changeValue;
                                        $newYearly = $item->price_yearly + ($changeValue * 12);
                                        break;
                                    case PriceChange::CHANGE_TYPE_FIXED_VALUE:
                                        $newMonthly = $changeValue;
                                        $newYearly = $changeValue * 12;
                                        break;
                                }

                                $preview .= "• {$item->name}: ";
                                $preview .= "€" . number_format($item->price_monthly, 2) . " → €" . number_format($newMonthly, 2) . " (monthly), ";
                                $preview .= "€" . number_format($item->price_yearly, 2) . " → €" . number_format($newYearly, 2) . " (yearly)\n";
                            }

                            return new \Illuminate\Support\HtmlString('<pre style="white-space: pre-wrap; font-family: monospace; font-size: 12px;">' . $preview . '</pre>');
                        }),
                ])
                ->hidden(fn ($get) => empty($get('billable_item_codes')) || !$get('change_type') || !$get('change_value')),
        ];
    }

    protected function getFormActions(): array
    {
        return [
            Actions\Action::make('create')
                ->label('Create Price Changes')
                ->action(function () {
                    $this->createBulkPriceChanges();
                })
                ->requiresConfirmation()
                ->modalHeading('Create Bulk Price Changes')
                ->modalDescription('Are you sure you want to create price changes for all selected items?')
                ->modalSubmitActionLabel('Yes, create them'),
        ];
    }

    public function createBulkPriceChanges(): void
    {
        $formData = $this->form->getState();

        $codes = $formData['billable_item_codes'] ?? [];
        $effectiveDate = $formData['effective_date'] ?? null;
        $changeType = $formData['change_type'] ?? null;
        $changeValue = $formData['change_value'] ?? null;
        $reason = $formData['reason'] ?? null;

        if (empty($codes)) {
            Notification::make()
                ->warning()
                ->title('No Items Selected')
                ->body('Please select at least one billable item.')
                ->send();
            return;
        }

        if (!$effectiveDate || !$changeType || $changeValue === null) {
            Notification::make()
                ->warning()
                ->title('Missing Required Fields')
                ->body('Please fill in all required fields: Effective Date, Change Type, and Change Value.')
                ->send();
            return;
        }

        try {
            DB::beginTransaction();

            $created = 0;
            $items = BillableItem::whereIn('code', $codes)->get();

            foreach ($items as $item) {
                // Calculate new prices
                $newMonthly = 0;
                $newYearly = 0;

                switch ($changeType) {
                    case PriceChange::CHANGE_TYPE_PERCENTAGE:
                        $multiplier = 1 + ($changeValue / 100);
                        $newMonthly = round($item->price_monthly * $multiplier, 2);
                        $newYearly = round($item->price_yearly * $multiplier, 2);
                        break;
                    case PriceChange::CHANGE_TYPE_FIXED_INCREASE:
                        $newMonthly = $item->price_monthly + $changeValue;
                        $newYearly = $item->price_yearly + ($changeValue * 12);
                        break;
                    case PriceChange::CHANGE_TYPE_FIXED_VALUE:
                        $newMonthly = $changeValue;
                        $newYearly = $changeValue * 12;
                        break;
                }

                // Create price change
                PriceChange::create([
                    'billable_item_code' => $item->code,
                    'effective_date' => $effectiveDate,
                    'change_type' => $changeType,
                    'change_value' => $changeValue,
                    'new_price_monthly' => $newMonthly,
                    'new_price_yearly' => $newYearly,
                    'reason' => $reason,
                    'status' => PriceChange::STATUS_SCHEDULED,
                    'created_by' => Auth::id(),
                ]);

                $created++;
            }

            DB::commit();

            Notification::make()
                ->success()
                ->title('Bulk Price Changes Created!')
                ->body("Successfully created {$created} price change(s).")
                ->send();

            // Reset form
            $this->form->fill();

            // Redirect to price changes list
            $this->redirect(route('filament.super-admin.resources.price-changes.index'));

        } catch (\Exception $e) {
            DB::rollBack();

            Notification::make()
                ->danger()
                ->title('Error Creating Price Changes')
                ->body('Error: ' . $e->getMessage())
                ->send();
        }
    }
}
