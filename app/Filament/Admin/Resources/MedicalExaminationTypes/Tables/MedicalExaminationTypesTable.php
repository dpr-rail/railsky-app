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
                    ->label(__('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),
                TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable(),
                TextColumn::make('type')
                    ->label(__('railsky.labels.type'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'medical' => __('railsky.options.examination_type.medical_short'),
                        'psychological' => __('railsky.options.examination_type.psychological_short'),
                        'combined' => __('railsky.options.examination_type.combined_short'),
                        default => $state,
                    })
                    ->searchable(),
                TextColumn::make('validity_months')
                    ->label(__('railsky.labels.validity_months_with_unit'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('renewal_reminder_days')
                    ->label(__('railsky.labels.reminder_days_short'))
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_mandatory')
                    ->label(__('railsky.labels.mandatory'))
                    ->boolean(),
                IconColumn::make('requires_external_provider')
                    ->label(__('railsky.labels.external_short'))
                    ->boolean(),
                TextColumn::make('standard_cost')
                    ->label(__('railsky.labels.cost'))
                    ->money('EUR')
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('railsky.fields.active'))
                    ->boolean(),
                TextColumn::make('sort_order')
                    ->label(__('railsky.labels.order_short'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                \Filament\Tables\Filters\SelectFilter::make('type')
                    ->label(__('railsky.labels.type'))
                    ->options([
                        'medical' => __('railsky.options.examination_type.medical_short'),
                        'psychological' => __('railsky.options.examination_type.psychological_short'),
                        'combined' => __('railsky.options.examination_type.combined_short'),
                    ]),
                \Filament\Tables\Filters\SelectFilter::make('is_active')
                    ->label(__('railsky.fields.status'))
                    ->options([
                        '1' => __('railsky.options.status.active'),
                        '0' => __('railsky.options.status.inactive'),
                    ]),
                \Filament\Tables\Filters\SelectFilter::make('is_mandatory')
                    ->label(__('railsky.labels.mandatory_examination'))
                    ->options([
                        '1' => __('railsky.labels.yes'),
                        '0' => __('railsky.labels.no'),
                    ]),
            ])
            ->recordActions([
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
