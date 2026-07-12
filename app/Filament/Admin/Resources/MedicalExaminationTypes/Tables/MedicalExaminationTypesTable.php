<?php

namespace App\Filament\Admin\Resources\MedicalExaminationTypes\Tables;

use Filament\Actions;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MedicalExaminationTypesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('display_name')
                    ->label('Name')
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),
                TextColumn::make('code')
                    ->label('Code')
                    ->searchable(),
                TextColumn::make('type')
                    ->label('Typ')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'medical' => 'Medizinisch',
                        'psychological' => 'Psychologisch',
                        'combined' => 'Kombiniert',
                        default => $state,
                    })
                    ->searchable(),
                TextColumn::make('validity_months')
                    ->label('Gültigkeit (Monate)')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('renewal_reminder_days')
                    ->label('Erinnerung (Tage)')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_mandatory')
                    ->label('Pflicht')
                    ->boolean(),
                IconColumn::make('requires_external_provider')
                    ->label('Extern')
                    ->boolean(),
                TextColumn::make('standard_cost')
                    ->label('Kosten')
                    ->money('EUR')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktiv')
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label('Reihenfolge')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Erstellt am')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('type')
                    ->label('Typ')
                    ->options([
                        'medical' => 'Medizinisch',
                        'psychological' => 'Psychologisch',
                        'combined' => 'Kombiniert',
                    ]),
                \Filament\Tables\Filters\SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        '1' => 'Aktiv',
                        '0' => 'Inaktiv',
                    ]),
                \Filament\Tables\Filters\SelectFilter::make('is_mandatory')
                    ->label('Pflichtuntersuchung')
                    ->options([
                        '1' => 'Ja',
                        '0' => 'Nein',
                    ]),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }
}
