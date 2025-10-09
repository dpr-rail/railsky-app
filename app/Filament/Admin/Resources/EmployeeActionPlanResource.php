<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeActionPlanResource\Pages;
use App\Models\EmployeeActionPlan;
use App\Models\Employee;
use App\Models\EmployeeSuspension;
use App\Models\Translation;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EmployeeActionPlanResource extends Resource
{
    protected static ?string $model = EmployeeActionPlan::class;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-clipboard-document-list";

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return Translation::getTranslation('railsky.resources.employee_action_plan.navigation_label', 'Action Plans');
    }

    public static function getLabel(): string
    {
        return Translation::getTranslation('railsky.resources.employee_action_plan.label', 'Action Plan');
    }

    public static function getPluralLabel(): string
    {
        return Translation::getTranslation('railsky.resources.employee_action_plan.plural_label', 'Action Plans');
    }

    public static function getNavigationGroup(): ?string
    {
        return Translation::getTranslation('railsky.navigation.groups.personnel_management', 'Personnel Management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(Translation::getTranslation('railsky.sections.general_information', 'General Information'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label(Translation::getTranslation('railsky.labels.employee', 'Employee'))
                            ->relationship('employee', 'employee_number')
                            ->getOptionLabelFromRecordUsing(fn ($record) =>
                                "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                            )
                            ->searchable(['employee_number', 'first_name', 'last_name'])
                            ->required(),

                        Forms\Components\Select::make('employee_suspension_id')
                            ->label(Translation::getTranslation('railsky.labels.related_suspension', 'Related Suspension'))
                            ->relationship('suspension', 'id')
                            ->getOptionLabelFromRecordUsing(fn ($record) =>
                                $record->suspensionReason->name . ' (' . $record->start_date->format('d.m.Y') . ')'
                            )
                            ->searchable()
                            ->nullable()
                            ->helperText(Translation::getTranslation('railsky.help.suspension_optional', 'Optional - only if action plan is related to a suspension')),

                        Forms\Components\TextInput::make('title')
                            ->label(Translation::getTranslation('railsky.labels.title', 'Title'))
                            ->required()
                            ->maxLength(255),

                        Forms\Components\Textarea::make('description')
                            ->label(Translation::getTranslation('railsky.labels.description', 'Description'))
                            ->rows(3),

                        Forms\Components\DatePicker::make('deadline')
                            ->label(Translation::getTranslation('railsky.labels.deadline', 'Deadline'))
                            ->nullable()
                            ->helperText(Translation::getTranslation('railsky.help.deadline_standalone', 'Required only for standalone action plans (not from suspension)')),

                        Forms\Components\Select::make('status')
                            ->label(Translation::getTranslation('railsky.labels.status', 'Status'))
                            ->options([
                                'pending' => Translation::getTranslation('railsky.status.pending', 'Pending'),
                                'in_progress' => Translation::getTranslation('railsky.status.in_progress', 'In Progress'),
                                'completed' => Translation::getTranslation('railsky.status.completed', 'Completed'),
                                'failed' => Translation::getTranslation('railsky.status.failed', 'Failed'),
                                'cancelled' => Translation::getTranslation('railsky.status.cancelled', 'Cancelled'),
                            ])
                            ->default('pending')
                            ->required(),

                        Forms\Components\Textarea::make('notes')
                            ->label(Translation::getTranslation('railsky.labels.notes', 'Notes'))
                            ->rows(3),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label(Translation::getTranslation('railsky.labels.employee_number', 'Employee Number'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(Translation::getTranslation('railsky.labels.employee_name', 'Employee Name'))
                    ->searchable(['first_name', 'last_name']),

                Tables\Columns\TextColumn::make('title')
                    ->label(Translation::getTranslation('railsky.labels.title', 'Title'))
                    ->searchable()
                    ->limit(50),

                Tables\Columns\IconColumn::make('suspension')
                    ->label(Translation::getTranslation('railsky.labels.type', 'Type'))
                    ->boolean()
                    ->getStateUsing(fn ($record) => !is_null($record->employee_suspension_id))
                    ->trueIcon('heroicon-o-exclamation-triangle')
                    ->falseIcon('heroicon-o-clipboard-document-list')
                    ->trueColor('danger')
                    ->falseColor('primary'),

                Tables\Columns\TextColumn::make('deadline')
                    ->label(Translation::getTranslation('railsky.labels.deadline', 'Deadline'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('progress')
                    ->label(Translation::getTranslation('railsky.labels.progress', 'Progress'))
                    ->formatStateUsing(fn ($record) =>
                        $record->total_tasks > 0
                            ? "{$record->completed_tasks}/{$record->total_tasks} (" . $record->getProgressPercentage() . "%)"
                            : '0/0'
                    ),

                Tables\Columns\BadgeColumn::make('status')
                    ->label(Translation::getTranslation('railsky.labels.status', 'Status'))
                    ->colors([
                        'secondary' => 'pending',
                        'warning' => 'in_progress',
                        'success' => 'completed',
                        'danger' => 'failed',
                        'gray' => 'cancelled',
                    ])
                    ->formatStateUsing(fn ($state) => Translation::getTranslation("railsky.status.$state", ucfirst($state))),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(Translation::getTranslation('railsky.labels.created_at', 'Created'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(Translation::getTranslation('railsky.labels.status', 'Status'))
                    ->options([
                        'pending' => Translation::getTranslation('railsky.status.pending', 'Pending'),
                        'in_progress' => Translation::getTranslation('railsky.status.in_progress', 'In Progress'),
                        'completed' => Translation::getTranslation('railsky.status.completed', 'Completed'),
                        'failed' => Translation::getTranslation('railsky.status.failed', 'Failed'),
                        'cancelled' => Translation::getTranslation('railsky.status.cancelled', 'Cancelled'),
                    ]),

                Tables\Filters\Filter::make('from_suspension')
                    ->label(Translation::getTranslation('railsky.filters.from_suspension', 'From Suspension'))
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('employee_suspension_id')),

                Tables\Filters\Filter::make('standalone')
                    ->label(Translation::getTranslation('railsky.filters.standalone', 'Standalone'))
                    ->query(fn (Builder $query): Builder => $query->whereNull('employee_suspension_id')),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    Actions\RestoreBulkAction::make(),
                    Actions\ForceDeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployeeActionPlans::route('/'),
            'create' => Pages\CreateEmployeeActionPlan::route('/create'),
            'edit' => Pages\EditEmployeeActionPlan::route('/{record}/edit'),
            'view' => Pages\ViewEmployeeActionPlan::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
