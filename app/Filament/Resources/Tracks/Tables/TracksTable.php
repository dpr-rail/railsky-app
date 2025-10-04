<?php

namespace App\Filament\Resources\Tracks\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class TracksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('track_id')
                    ->label('Track ID')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('track_type')
                    ->label('Type')
                    ->badge()
                    ->colors([
                        'primary' => 'main_line',
                        'secondary' => 'branch_line',
                        'success' => 'platform_track',
                        'warning' => 'yard_track',
                        'gray' => 'siding',
                    ]),
                Tables\Columns\TextColumn::make('length')
                    ->label('Length (m)')
                    ->numeric()
                    ->suffix(' m')
                    ->sortable(),
                Tables\Columns\TextColumn::make('max_speed')
                    ->label('Max Speed')
                    ->numeric()
                    ->suffix(' km/h')
                    ->sortable(),
                Tables\Columns\TextColumn::make('gauge')
                    ->label('Gauge')
                    ->formatStateUsing(fn (string $state): string => $state . 'mm'),
                Tables\Columns\TextColumn::make('electrification_type')
                    ->label('Electrification')
                    ->badge()
                    ->colors([
                        'danger' => 'none',
                        'success' => fn ($state) => $state !== 'none',
                    ]),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->colors([
                        'success' => 'active',
                        'warning' => 'maintenance',
                        'danger' => 'decommissioned',
                        'gray' => 'inactive',
                        'info' => 'under_construction',
                    ]),
                Tables\Columns\TextColumn::make('operationalPointFrom.name')
                    ->label('From')
                    ->limit(20),
                Tables\Columns\TextColumn::make('operationalPointTo.name')
                    ->label('To')
                    ->limit(20),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('track_type')
                    ->options([
                        'main_line' => 'Main Line',
                        'branch_line' => 'Branch Line',
                        'siding' => 'Siding',
                        'yard_track' => 'Yard Track',
                        'platform_track' => 'Platform Track',
                        'service_track' => 'Service Track',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'inactive' => 'Inactive',
                        'under_construction' => 'Under Construction',
                        'maintenance' => 'Under Maintenance',
                        'decommissioned' => 'Decommissioned',
                    ]),
                Tables\Filters\SelectFilter::make('electrification_type')
                    ->label('Electrification')
                    ->options([
                        'none' => 'Not Electrified',
                        'ac_15kv' => 'AC 15kV 16.7Hz',
                        'ac_25kv' => 'AC 25kV 50Hz',
                        'dc_750v' => 'DC 750V',
                        'dc_1500v' => 'DC 1500V',
                        'dc_3000v' => 'DC 3000V',
                    ]),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                Actions\Action::make('view_signals')
                    ->label('Signals')
                    ->icon('heroicon-o-signal')
                    ->action(function ($record) {
                        // TODO: Redirect to signals for this track
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('name');
    }
}
