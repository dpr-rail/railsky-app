<?php

namespace App\Filament\Admin\Resources\InfLevelCrossingResource\RelationManagers;

use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TrafficCountsRelationManager extends RelationManager
{
    protected static string $relationship = 'trafficCounts';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('railsky.infrastructure.level_crossing.tabs.traffic_counts');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('count_day')
                ->label(__('railsky.infrastructure.level_crossing.fields.count_day'))
                ->options([
                    1 => __('railsky.infrastructure.level_crossing.labels.count_day_1'),
                    2 => __('railsky.infrastructure.level_crossing.labels.count_day_2'),
                    3 => __('railsky.infrastructure.level_crossing.labels.count_day_3'),
                ])
                ->required(),

            DatePicker::make('count_date')
                ->label(__('railsky.infrastructure.level_crossing.fields.count_date')),

            Select::make('weekday')
                ->label(__('railsky.infrastructure.level_crossing.fields.weekday'))
                ->options([
                    1 => 'Montag',
                    2 => 'Dienstag',
                    3 => 'Mittwoch',
                    4 => 'Donnerstag',
                    5 => 'Freitag',
                    6 => 'Samstag',
                    7 => 'Sonntag',
                ]),

            TextInput::make('counter_name')
                ->label(__('railsky.infrastructure.level_crossing.fields.counter_name'))
                ->maxLength(255),

            \Filament\Schemas\Components\Section::make(__('railsky.infrastructure.level_crossing.sections.daily_totals'))
                ->columns(2)
                ->schema([
                    TextInput::make('total_motorcycles')
                        ->label('Motorräder (M)')
                        ->numeric()
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($component, $state, $set, $get) => self::recalcK($set, $get)),

                    TextInput::make('total_cars')
                        ->label('PKW')
                        ->numeric()
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($component, $state, $set, $get) => self::recalcK($set, $get)),

                    TextInput::make('total_trucks')
                        ->label('LKW')
                        ->numeric()
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($component, $state, $set, $get) => self::recalcK($set, $get)),

                    TextInput::make('total_truck_trains')
                        ->label('Lastzüge (Lkz)')
                        ->numeric()
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($component, $state, $set, $get) => self::recalcK($set, $get)),
                ]),

            \Filament\Schemas\Components\Section::make('Berechnete Werte (Anlage 14)')
                ->columns(2)
                ->schema([
                    TextInput::make('pcu_sum')
                        ->label('PKW-E Summe')
                        ->numeric()
                        ->readOnly()
                        ->helperText('M×0,5 + PKW×1 + LKW×2 + Lkz×3,5'),

                    TextInput::make('k_daily')
                        ->label('K-Tageswert (PKW-E/Tag)')
                        ->numeric()
                        ->readOnly()
                        ->helperText('PKW-E Summe × 1,1'),
                ]),

            Textarea::make('notes')
                ->label(__('railsky.infrastructure.level_crossing.fields.notes'))
                ->rows(2),
        ]);
    }

    private static function recalcK(callable $set, callable $get): void
    {
        $m = (float) ($get('total_motorcycles') ?? 0);
        $pkw = (float) ($get('total_cars') ?? 0);
        $lkw = (float) ($get('total_trucks') ?? 0);
        $lkz = (float) ($get('total_truck_trains') ?? 0);

        $pcu = $m * 0.5 + $pkw * 1.0 + $lkw * 2.0 + $lkz * 3.5;
        $k = round($pcu * 1.1, 1);

        $set('pcu_sum', round($pcu, 1));
        $set('k_daily', $k);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('count_day')
                    ->label('Zähltag')
                    ->formatStateUsing(fn ($state) => "Tag {$state}")
                    ->badge(),

                TextColumn::make('count_date')
                    ->label('Datum')
                    ->date('d.m.Y'),

                TextColumn::make('weekday_label')
                    ->label('Wochentag'),

                TextColumn::make('total_cars')
                    ->label('PKW'),

                TextColumn::make('total_trucks')
                    ->label('LKW'),

                TextColumn::make('k_daily')
                    ->label('K-Wert')
                    ->numeric(1)
                    ->suffix(' PKW-E/Tag'),

                TextColumn::make('counter_name')
                    ->label('Zähler')
                    ->toggleable(),
            ])
            ->defaultSort('count_day')
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->headerActions([
                Actions\CreateAction::make(),
            ]);
    }
}
