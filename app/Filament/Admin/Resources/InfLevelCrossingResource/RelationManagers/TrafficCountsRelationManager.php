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
                    1 => __('railsky.infrastructure.level_crossing.options.weekday.1'),
                    2 => __('railsky.infrastructure.level_crossing.options.weekday.2'),
                    3 => __('railsky.infrastructure.level_crossing.options.weekday.3'),
                    4 => __('railsky.infrastructure.level_crossing.options.weekday.4'),
                    5 => __('railsky.infrastructure.level_crossing.options.weekday.5'),
                    6 => __('railsky.infrastructure.level_crossing.options.weekday.6'),
                    7 => __('railsky.infrastructure.level_crossing.options.weekday.7'),
                ]),

            TextInput::make('counter_name')
                ->label(__('railsky.infrastructure.level_crossing.fields.counter_name'))
                ->maxLength(255),

            \Filament\Schemas\Components\Section::make(__('railsky.infrastructure.level_crossing.sections.daily_totals'))
                ->columns(2)
                ->schema([
                    TextInput::make('total_motorcycles')
                        ->label(__('railsky.infrastructure.level_crossing.fields.total_motorcycles'))
                        ->numeric()
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($component, $state, $set, $get) => self::recalcK($set, $get)),

                    TextInput::make('total_cars')
                        ->label(__('railsky.infrastructure.level_crossing.fields.total_cars'))
                        ->numeric()
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($component, $state, $set, $get) => self::recalcK($set, $get)),

                    TextInput::make('total_trucks')
                        ->label(__('railsky.infrastructure.level_crossing.fields.total_trucks'))
                        ->numeric()
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($component, $state, $set, $get) => self::recalcK($set, $get)),

                    TextInput::make('total_truck_trains')
                        ->label(__('railsky.infrastructure.level_crossing.fields.total_truck_trains'))
                        ->numeric()
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($component, $state, $set, $get) => self::recalcK($set, $get)),
                ]),

            \Filament\Schemas\Components\Section::make(__('railsky.infrastructure.level_crossing.sections.calculated_values'))
                ->columns(2)
                ->schema([
                    TextInput::make('pcu_sum')
                        ->label(__('railsky.infrastructure.level_crossing.fields.pcu_sum'))
                        ->numeric()
                        ->readOnly()
                        ->helperText(t('railsky.infrastructure.level_crossing.help.pcu_formula')),

                    TextInput::make('k_daily')
                        ->label(__('railsky.infrastructure.level_crossing.fields.k_daily'))
                        ->numeric()
                        ->readOnly()
                        ->helperText(t('railsky.infrastructure.level_crossing.help.k_daily_formula')),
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
                    ->label(__('railsky.infrastructure.level_crossing.fields.count_day'))
                    ->formatStateUsing(fn ($state) => __('railsky.infrastructure.level_crossing.labels.day_prefix', ['day' => $state]))
                    ->badge(),

                TextColumn::make('count_date')
                    ->label(__('railsky.infrastructure.level_crossing.labels.date_short'))
                    ->date('d.m.Y'),

                TextColumn::make('weekday_label')
                    ->label(__('railsky.infrastructure.level_crossing.fields.weekday')),

                TextColumn::make('total_cars')
                    ->label(__('railsky.infrastructure.level_crossing.fields.total_cars')),

                TextColumn::make('total_trucks')
                    ->label(__('railsky.infrastructure.level_crossing.fields.total_trucks')),

                TextColumn::make('k_daily')
                    ->label(__('railsky.infrastructure.level_crossing.labels.k_value_short'))
                    ->numeric(1)
                    ->suffix(' PKW-E/Tag'),

                TextColumn::make('counter_name')
                    ->label(__('railsky.infrastructure.level_crossing.fields.counter_name'))
                    ->toggleable(),
            ])
            ->defaultSort('count_day')
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->headerActions([
                Actions\CreateAction::make(),
            ]);
    }
}
