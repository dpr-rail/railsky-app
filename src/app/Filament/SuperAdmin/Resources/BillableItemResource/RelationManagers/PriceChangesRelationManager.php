<?php

namespace App\Filament\SuperAdmin\Resources\BillableItemResource\RelationManagers;

use App\Models\PriceChange;
use App\Models\BillableItem;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;

class PriceChangesRelationManager extends RelationManager
{
    protected static string $relationship = 'priceChanges';

    protected static ?string $title = 'Preisverlauf & Geplante Änderungen';

    protected static ?string $label = 'Preisänderung';

    protected static ?string $pluralLabel = 'Preisänderungen';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\Section::make('Aktuelle Preise')
                    ->description(fn () => 'Monatlich: €' . number_format($this->getOwnerRecord()->price_monthly, 2) . ' | Jährlich: €' . number_format($this->getOwnerRecord()->price_yearly, 2))
                    ->schema([])
                    ->collapsible(),

                Forms\Components\Section::make('Preisänderung Details')
                    ->schema([
                        Forms\Components\DatePicker::make('effective_date')
                            ->label('Gültig ab')
                            ->required()
                            ->minDate(now())
                            ->helperText('Ab diesem Datum gilt der neue Preis für alle Neuabschlüsse und Verlängerungen')
                            ->default(now()->addMonth()),

                        Forms\Components\Select::make('change_type')
                            ->label('Art der Änderung')
                            ->required()
                            ->options([
                                PriceChange::CHANGE_TYPE_PERCENTAGE => 'Prozentuale Erhöhung',
                                PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'Fester Betrag (Erhöhung)',
                                PriceChange::CHANGE_TYPE_FIXED_VALUE => 'Neuer Festpreis',
                            ])
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                // Reset calculated prices when type changes
                                $set('new_price_monthly', null);
                                $set('new_price_yearly', null);
                            })
                            ->helperText('Wählen Sie, wie die Preisänderung berechnet werden soll'),

                        Forms\Components\TextInput::make('change_value')
                            ->label(fn ($get) => match ($get('change_type')) {
                                PriceChange::CHANGE_TYPE_PERCENTAGE => 'Prozentsatz (%)',
                                PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'Erhöhungsbetrag (€)',
                                PriceChange::CHANGE_TYPE_FIXED_VALUE => 'Neuer Monatspreis (€)',
                                default => 'Wert',
                            })
                            ->required()
                            ->numeric()
                            ->step(0.01)
                            ->suffix(fn ($get) => match ($get('change_type')) {
                                PriceChange::CHANGE_TYPE_PERCENTAGE => '%',
                                default => '€',
                            })
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                $this->calculateNewPrices($get, $set, $state);
                            })
                            ->helperText(fn ($get) => match ($get('change_type')) {
                                PriceChange::CHANGE_TYPE_PERCENTAGE => 'Beispiel: 5 für 5% Erhöhung',
                                PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'Beispiel: 10 für €10 Erhöhung',
                                PriceChange::CHANGE_TYPE_FIXED_VALUE => 'Beispiel: 150 für neuen Monatspreis von €150',
                                default => '',
                            }),

                        Forms\Components\Textarea::make('reason')
                            ->label('Begründung')
                            ->rows(3)
                            ->helperText('Warum wird der Preis geändert? (Optional, aber empfohlen)')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Vorschau: Neue Preise')
                    ->schema([
                        Forms\Components\Placeholder::make('preview')
                            ->label('')
                            ->content(function ($get) {
                                $newMonthly = $get('new_price_monthly');
                                $newYearly = $get('new_price_yearly');
                                $currentMonthly = $this->getOwnerRecord()->price_monthly;
                                $currentYearly = $this->getOwnerRecord()->price_yearly;

                                if (!$newMonthly || !$newYearly) {
                                    return 'Bitte wählen Sie einen Änderungstyp und geben Sie einen Wert ein.';
                                }

                                $diffMonthly = $newMonthly - $currentMonthly;
                                $diffYearly = $newYearly - $currentYearly;
                                $diffPercentMonthly = $currentMonthly > 0 ? round(($diffMonthly / $currentMonthly) * 100, 2) : 0;
                                $diffPercentYearly = $currentYearly > 0 ? round(($diffYearly / $currentYearly) * 100, 2) : 0;

                                return view('filament.components.price-change-preview', [
                                    'currentMonthly' => $currentMonthly,
                                    'currentYearly' => $currentYearly,
                                    'newMonthly' => $newMonthly,
                                    'newYearly' => $newYearly,
                                    'diffMonthly' => $diffMonthly,
                                    'diffYearly' => $diffYearly,
                                    'diffPercentMonthly' => $diffPercentMonthly,
                                    'diffPercentYearly' => $diffPercentYearly,
                                ]);
                            }),

                        Forms\Components\Hidden::make('new_price_monthly'),
                        Forms\Components\Hidden::make('new_price_yearly'),
                    ]),
            ]);
    }

    protected function calculateNewPrices($get, callable $set, $changeValue): void
    {
        $changeType = $get('change_type');
        $item = $this->getOwnerRecord();

        if (!$changeType || !$changeValue) {
            return;
        }

        $currentMonthly = $item->price_monthly;
        $currentYearly = $item->price_yearly;

        switch ($changeType) {
            case PriceChange::CHANGE_TYPE_PERCENTAGE:
                $multiplier = 1 + ($changeValue / 100);
                $set('new_price_monthly', round($currentMonthly * $multiplier, 2));
                $set('new_price_yearly', round($currentYearly * $multiplier, 2));
                break;

            case PriceChange::CHANGE_TYPE_FIXED_INCREASE:
                $set('new_price_monthly', $currentMonthly + $changeValue);
                $set('new_price_yearly', $currentYearly + ($changeValue * 12));
                break;

            case PriceChange::CHANGE_TYPE_FIXED_VALUE:
                $set('new_price_monthly', $changeValue);
                $set('new_price_yearly', $changeValue * 12);
                break;
        }
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('effective_date')
            ->columns([
                Tables\Columns\TextColumn::make('effective_date')
                    ->label('Gültig ab')
                    ->date('d.m.Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        PriceChange::STATUS_SCHEDULED => 'warning',
                        PriceChange::STATUS_ACTIVE => 'success',
                        PriceChange::STATUS_SUPERSEDED => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        PriceChange::STATUS_SCHEDULED => 'Geplant',
                        PriceChange::STATUS_ACTIVE => 'Aktiv',
                        PriceChange::STATUS_SUPERSEDED => 'Überholt',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('change_type')
                    ->label('Änderungstyp')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        PriceChange::CHANGE_TYPE_PERCENTAGE => 'Prozentual',
                        PriceChange::CHANGE_TYPE_FIXED_INCREASE => 'Feste Erhöhung',
                        PriceChange::CHANGE_TYPE_FIXED_VALUE => 'Neuer Festpreis',
                        default => $state,
                    })
                    ->badge(),
                Tables\Columns\TextColumn::make('change_value')
                    ->label('Wert')
                    ->formatStateUsing(function ($record): string {
                        if ($record->change_type === PriceChange::CHANGE_TYPE_PERCENTAGE) {
                            return $record->change_value . '%';
                        }
                        return '€' . number_format($record->change_value, 2);
                    }),
                Tables\Columns\TextColumn::make('new_price_monthly')
                    ->label('Neu: Monatlich')
                    ->money('EUR')
                    ->tooltip(function ($record) {
                        $current = $record->billableItem->price_monthly;
                        $diff = $record->new_price_monthly - $current;
                        $percent = $current > 0 ? round(($diff / $current) * 100, 2) : 0;
                        return "Vorher: €{$current} | Änderung: €{$diff} ({$percent}%)";
                    }),
                Tables\Columns\TextColumn::make('new_price_yearly')
                    ->label('Neu: Jährlich')
                    ->money('EUR')
                    ->tooltip(function ($record) {
                        $current = $record->billableItem->price_yearly;
                        $diff = $record->new_price_yearly - $current;
                        $percent = $current > 0 ? round(($diff / $current) * 100, 2) : 0;
                        return "Vorher: €{$current} | Änderung: €{$diff} ({$percent}%)";
                    }),
                Tables\Columns\TextColumn::make('reason')
                    ->label('Begründung')
                    ->limit(30)
                    ->tooltip(fn ($record) => $record->reason),
                Tables\Columns\TextColumn::make('creator.name')
                    ->label('Erstellt von')
                    ->default('System')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        PriceChange::STATUS_SCHEDULED => 'Geplant',
                        PriceChange::STATUS_ACTIVE => 'Aktiv',
                        PriceChange::STATUS_SUPERSEDED => 'Überholt',
                    ]),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->label('Preisänderung planen')
                    ->icon('heroicon-o-plus')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['billable_item_code'] = $this->getOwnerRecord()->code;
                        $data['status'] = PriceChange::STATUS_SCHEDULED;
                        $data['created_by'] = Auth::id();
                        return $data;
                    })
                    ->after(function () {
                        Notification::make()
                            ->success()
                            ->title('Preisänderung geplant')
                            ->body('Die Preisänderung wird am angegebenen Datum automatisch aktiviert.')
                            ->send();
                    }),
            ])
            ->actions([
                Actions\Action::make('activate_now')
                    ->label('Jetzt aktivieren')
                    ->icon('heroicon-o-bolt')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Preisänderung sofort aktivieren?')
                    ->modalDescription('Dies wird die neuen Preise sofort aktivieren, unabhängig vom geplanten Datum.')
                    ->action(function (PriceChange $record) {
                        $record->activate();

                        Notification::make()
                            ->success()
                            ->title('Preise aktualisiert')
                            ->body('Die neuen Preise sind jetzt aktiv.')
                            ->send();
                    })
                    ->visible(fn (PriceChange $record) => $record->status === PriceChange::STATUS_SCHEDULED),
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->visible(fn (PriceChange $record) => $record->status !== PriceChange::STATUS_ACTIVE),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make()
                        ->before(function ($records) {
                            // Prevent deleting active price changes
                            if ($records->contains('status', PriceChange::STATUS_ACTIVE)) {
                                Notification::make()
                                    ->danger()
                                    ->title('Fehler')
                                    ->body('Aktive Preisänderungen können nicht gelöscht werden.')
                                    ->send();
                                return false;
                            }
                        }),
                ]),
            ])
            ->defaultSort('effective_date', 'desc');
    }
}
