<?php

namespace App\Filament\Admin\Resources\InfElementResource\RelationManagers;

use App\Models\InfDefect;
use App\Models\InfDefectSeverityType;
use App\Models\InfInspectionExecution;
use App\Models\User;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class DefectsRelationManager extends RelationManager
{
    protected static string $relationship = 'defects';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('railsky.inspection.resources.defect.plural_label');
    }

    public function form(Schema $schema): Schema
    {
        $element = $this->getOwnerRecord();

        return $schema->schema([
            Section::make(__('railsky.inspection.sections.defect_details'))
                ->schema([
                    Forms\Components\TextInput::make('code')
                        ->label(__('railsky.labels.code'))
                        ->maxLength(100),
                    Forms\Components\TextInput::make('title')
                        ->label(__('railsky.fields.title'))
                        ->required()
                        ->maxLength(255),
                    Forms\Components\Textarea::make('description')
                        ->label(__('railsky.fields.description'))
                        ->rows(3)
                        ->columnSpanFull(),
                    Forms\Components\Select::make('severity')
                        ->label(__('railsky.inspection.labels.severity'))
                        ->options(fn () => InfDefectSeverityType::toSelectOptions())
                        ->required()
                        ->default(fn () => InfDefectSeverityType::active()->first()?->code),
                    Forms\Components\Select::make('status')
                        ->label(__('railsky.fields.status'))
                        ->options([
                            InfDefect::STATUS_OPEN => __('railsky.inspection.options.defect_status.open'),
                            InfDefect::STATUS_IN_PROGRESS => __('railsky.inspection.options.defect_status.in_progress'),
                            InfDefect::STATUS_RESOLVED => __('railsky.inspection.options.defect_status.resolved'),
                            InfDefect::STATUS_VERIFIED => __('railsky.inspection.options.defect_status.verified'),
                        ])
                        ->required()
                        ->default(InfDefect::STATUS_OPEN),
                ])->columns(2),

            Section::make('GPS-Koordinaten')
                ->schema([
                    Forms\Components\TextInput::make('latitude')
                        ->label('Latitude')
                        ->numeric()
                        ->step(0.0000001)
                        ->placeholder('z.B. 48.1234567'),
                    Forms\Components\TextInput::make('longitude')
                        ->label('Longitude')
                        ->numeric()
                        ->step(0.0000001)
                        ->placeholder('z.B. 11.1234567'),
                ])->columns(2)
                ->collapsed()
                ->collapsible(),

            Section::make(__('railsky.inspection.sections.assignment'))
                ->schema([
                    Forms\Components\Select::make('inspection_execution_id')
                        ->label(__('railsky.inspection.resources.execution.label'))
                        ->options(
                            InfInspectionExecution::completed()
                                ->where('element_id', $element->id)
                                ->with('inspectionEvent')
                                ->get()
                                ->mapWithKeys(fn ($e) => [
                                    $e->id => ($e->inspectionEvent->name ?? '?').
                                        ' ('.($e->executed_at?->format('d.m.Y') ?? '?').')',
                                ])
                        )
                        ->searchable()
                        ->nullable(),
                    Forms\Components\Select::make('assigned_to_id')
                        ->label(__('railsky.inspection.labels.assigned_to'))
                        ->options(User::orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),
                    Forms\Components\DatePicker::make('due_date')
                        ->label(__('railsky.inspection.labels.due_date')),
                ])->columns(2),

            Section::make(__('railsky.inspection.labels.photos'))
                ->schema([
                    Forms\Components\FileUpload::make('photos')
                        ->label(__('railsky.inspection.labels.photos'))
                        ->multiple()
                        ->image()
                        ->directory('defect-photos')
                        ->columnSpanFull(),
                ])
                ->collapsed(),

            Section::make(__('railsky.inspection.sections.resolution'))
                ->schema([
                    Forms\Components\DateTimePicker::make('resolved_at')
                        ->label(__('railsky.inspection.labels.resolved_at')),
                    Forms\Components\Select::make('resolved_by_id')
                        ->label(__('railsky.fields.resolved_by'))
                        ->options(User::orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->nullable(),
                ])->columns(2)
                ->collapsed(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('railsky.fields.title'))
                    ->searchable()
                    ->limit(50),
                Tables\Columns\TextColumn::make('severity')
                    ->label(__('railsky.inspection.labels.severity'))
                    ->badge()
                    ->color(function (string $state): string {
                        static $colors = null;
                        $colors ??= InfDefectSeverityType::pluck('color', 'code')->toArray();

                        return $colors[$state] ?? 'gray';
                    })
                    ->formatStateUsing(function (string $state): string {
                        static $labels = null;
                        $labels ??= InfDefectSeverityType::pluck('label', 'code')->toArray();

                        return $labels[$state] ?? $state;
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('railsky.fields.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        InfDefect::STATUS_OPEN => 'danger',
                        InfDefect::STATUS_IN_PROGRESS => 'warning',
                        InfDefect::STATUS_RESOLVED => 'success',
                        InfDefect::STATUS_VERIFIED => 'primary',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => __("railsky.inspection.options.defect_status.{$state}")),
                Tables\Columns\TextColumn::make('assignedTo.name')
                    ->label(__('railsky.inspection.labels.assigned_to'))
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('due_date')
                    ->label(__('railsky.inspection.labels.due_date'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->color(fn ($record) => ($record->due_date && $record->due_date->isPast()
                        && in_array($record->status, [InfDefect::STATUS_OPEN, InfDefect::STATUS_IN_PROGRESS]))
                        ? 'danger' : null)
                    ->placeholder('—'),
                Tables\Columns\IconColumn::make('has_gps')
                    ->label('GPS')
                    ->state(fn ($record) => $record->latitude !== null && $record->longitude !== null)
                    ->boolean()
                    ->trueIcon('heroicon-o-map-pin')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.fields.created_at'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('railsky.fields.status'))
                    ->options([
                        InfDefect::STATUS_OPEN => __('railsky.inspection.options.defect_status.open'),
                        InfDefect::STATUS_IN_PROGRESS => __('railsky.inspection.options.defect_status.in_progress'),
                        InfDefect::STATUS_RESOLVED => __('railsky.inspection.options.defect_status.resolved'),
                        InfDefect::STATUS_VERIFIED => __('railsky.inspection.options.defect_status.verified'),
                    ]),
                Tables\Filters\SelectFilter::make('severity')
                    ->label(__('railsky.inspection.labels.severity'))
                    ->options(fn () => InfDefectSeverityType::toSelectOptions()),
                Tables\Filters\Filter::make('overdue')
                    ->label(__('railsky.inspection.labels.overdue'))
                    ->query(fn ($query) => $query->overdue())
                    ->toggle(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        $element = $this->getOwnerRecord();
                        $data['line_id'] = $element->line_id;
                        $data['reported_by_id'] = auth()->id();

                        return $data;
                    }),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\Action::make('resolve')
                    ->label(__('railsky.inspection.options.defect_status.resolved'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => in_array($record->status, [InfDefect::STATUS_OPEN, InfDefect::STATUS_IN_PROGRESS]))
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->update([
                            'status' => InfDefect::STATUS_RESOLVED,
                            'resolved_at' => now(),
                            'resolved_by_id' => auth()->id(),
                        ]);
                        Notification::make()->success()
                            ->title(__('railsky.inspection.options.defect_status.resolved'))
                            ->send();
                    }),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
