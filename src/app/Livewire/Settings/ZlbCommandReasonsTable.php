<?php

namespace App\Livewire\Settings;

use App\Models\ZlbCommandReason;
use Filament\Actions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ZlbCommandReasonsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Befehlsgründe (Abschnitt a)';
    }

    public function getSectionDescription(): string
    {
        return 'Ril-436-Standardgründe (schreibgeschützt) und eigene Ergänzungen für Abschnitt a) des ZLB-Befehls.';
    }

    public function table(Table $table): Table
    {
        $tenantId = current_tenant()?->id;

        return $table
            ->query(
                ZlbCommandReason::query()
                    ->where(function ($q) use ($tenantId) {
                        $q->whereNull('tenant_id');
                        if ($tenantId) {
                            $q->orWhere('tenant_id', $tenantId);
                        }
                    })
                    ->orderBy('sort_order')
                    ->orderBy('reason_number')
            )
            ->columns([
                TextColumn::make('reason_number')
                    ->label('Nr.')
                    ->width('60px')
                    ->sortable(),
                TextColumn::make('reason_text')
                    ->label('Grund')
                    ->wrap()
                    ->searchable(),
                TextColumn::make('speed_type')
                    ->label('Geschwindigkeit')
                    ->formatStateUsing(fn ($state, $record) => match ($state) {
                        'auf_sicht' => 'Auf Sicht',
                        'fixed_km' => $record->speed_kmh ? "{$record->speed_kmh} km/h" : 'Fest (km/h)',
                        'variable' => 'Variabel',
                        default => '—',
                    })
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'auf_sicht' => 'warning',
                        'fixed_km' => 'info',
                        'variable' => 'gray',
                        default => 'gray',
                    }),
                TextColumn::make('tenant_id')
                    ->label('Quelle')
                    ->formatStateUsing(fn ($state) => $state ? 'Eigener Eintrag' : 'Ril 436')
                    ->badge()
                    ->color(fn ($state) => $state ? 'success' : 'gray'),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->filters([
                SelectFilter::make('speed_type')
                    ->label('Geschwindigkeitstyp')
                    ->options([
                        'auf_sicht' => 'Auf Sicht',
                        'fixed_km' => 'Feste km/h',
                        'variable' => 'Variabel',
                    ]),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->label('Eigenen Grund hinzufügen')
                    ->model(ZlbCommandReason::class)
                    ->form($this->getFormSchema())
                    ->mutateFormDataUsing(fn (array $data) => array_merge($data, [
                        'tenant_id' => current_tenant()?->id,
                    ])),
            ])
            ->actions([
                Actions\EditAction::make()
                    ->form($this->getFormSchema())
                    ->visible(fn ($record) => $record->tenant_id !== null),
                Actions\DeleteAction::make()
                    ->visible(fn ($record) => $record->tenant_id !== null),
            ])
            ->defaultSort('sort_order');
    }

    protected function getFormSchema(): array
    {
        return [
            TextInput::make('reason_number')
                ->label('Nummer')
                ->required()
                ->maxLength(10),
            TextInput::make('reason_text')
                ->label('Grund (Text)')
                ->required()
                ->columnSpanFull(),
            Select::make('speed_type')
                ->label('Geschwindigkeitstyp')
                ->options([
                    'auf_sicht' => 'Auf Sicht',
                    'fixed_km' => 'Fest (km/h)',
                    'variable' => 'Variabel',
                ])
                ->live(),
            TextInput::make('speed_kmh')
                ->label('km/h')
                ->numeric()
                ->visible(fn ($get) => $get('speed_type') === 'fixed_km'),
            TextInput::make('sort_order')
                ->label('Reihenfolge')
                ->numeric()
                ->default(100),
            Toggle::make('is_active')
                ->label('Aktiv')
                ->default(true),
        ];
    }
}
