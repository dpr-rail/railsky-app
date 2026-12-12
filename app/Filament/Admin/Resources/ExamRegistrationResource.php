<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ExamRegistrationResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\ExamRegistration;
use App\Models\ExamRegistrationForm;
use App\Models\ExamTypeSequence;
use App\Services\ExamRegistrationService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ExamRegistrationResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = ExamRegistration::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.exam_organization');
    }

    protected static ?int $navigationSort = 10;

    public static function getNavigationLabel(): string
    {
        return __('railsky.training.resources.exam_registration.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.training.resources.exam_registration.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.training.resources.exam_registration.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.training.sections.registration_information'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->relationship('employee', 'first_name')
                            ->label(t('railsky.training.labels.candidate'))
                            ->required()
                            ->searchable()
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->first_name.' '.$record->last_name),

                        Forms\Components\Select::make('exam_type_id')
                            ->relationship('examType', 'name')
                            ->label(t('railsky.training.labels.exam_type'))
                            ->required()
                            ->reactive(),

                        Forms\Components\Select::make('exam_type_sequence_id')
                            ->label(t('railsky.training.labels.exam_sequence'))
                            ->required()
                            ->options(function (Get $get) {
                                $examTypeId = $get('exam_type_id');
                                if (! $examTypeId) {
                                    return [];
                                }

                                return ExamTypeSequence::where('exam_type_id', $examTypeId)
                                    ->active()
                                    ->ordered()
                                    ->pluck('name', 'id');
                            })
                            ->reactive(),

                        Forms\Components\Select::make('exam_registration_form_id')
                            ->label(t('railsky.training.labels.registration_form'))
                            ->required()
                            ->options(function (Get $get) {
                                $examTypeId = $get('exam_type_id');
                                if (! $examTypeId) {
                                    return [];
                                }

                                return ExamRegistrationForm::where('exam_type_id', $examTypeId)
                                    ->active()
                                    ->pluck('name', 'id');
                            }),

                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => __('railsky.training.status.draft'),
                                'submitted' => __('railsky.training.status.submitted'),
                                'approved' => __('railsky.training.status.approved'),
                                'rejected' => __('railsky.training.status.rejected'),
                                'scheduled' => __('railsky.training.status.scheduled'),
                                'completed' => __('railsky.status.completed'),
                            ])
                            ->default('draft')
                            ->required(),

                        Forms\Components\DateTimePicker::make('scheduled_date')
                            ->label(t('railsky.training.labels.scheduled_date_field'))
                            ->visible(fn (Get $get) => in_array($get('status'), ['scheduled', 'completed'])),
                    ])
                    ->columns(2),

                Section::make(__('railsky.training.sections.form_responses'))
                    ->schema([
                        Forms\Components\KeyValue::make('form_responses')
                            ->label(t('railsky.training.labels.registration_form_data'))
                            ->addActionLabel(__('railsky.training.actions.add_field')),
                    ])
                    ->collapsed(),

                Section::make(__('railsky.training.sections.approval'))
                    ->schema([
                        Forms\Components\Select::make('approved_by_user_id')
                            ->relationship('approvedBy', 'name')
                            ->label(t('railsky.training.labels.approved_by'))
                            ->disabled(),

                        Forms\Components\DateTimePicker::make('approved_at')
                            ->label(t('railsky.training.labels.approval_date'))
                            ->disabled(),

                        Forms\Components\Textarea::make('rejection_reason')
                            ->label(t('railsky.training.labels.rejection_reason'))
                            ->rows(3)
                            ->visible(fn (Get $get) => $get('status') === 'rejected'),
                    ])
                    ->visible(fn (Get $get) => in_array($get('status'), ['approved', 'rejected']))
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\TextColumn::make('employee.first_name')
                    ->label(t('railsky.training.labels.candidate'))
                    ->formatStateUsing(fn ($record) => $record->employee->first_name.' '.$record->employee->last_name)
                    ->searchable(['employees.first_name', 'employees.last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('examType.name')
                    ->label(t('railsky.training.labels.exam_type'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('examTypeSequence.name')
                    ->label(t('railsky.training.labels.sequence'))
                    ->badge(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'submitted' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        'scheduled' => 'info',
                        'completed' => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('scheduled_date')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => __('railsky.training.status.draft'),
                        'submitted' => __('railsky.training.status.submitted'),
                        'approved' => __('railsky.training.status.approved'),
                        'rejected' => __('railsky.training.status.rejected'),
                        'scheduled' => __('railsky.training.status.scheduled'),
                        'completed' => __('railsky.status.completed'),
                    ]),

                Tables\Filters\SelectFilter::make('exam_type_id')
                    ->relationship('examType', 'name')
                    ->label(t('railsky.training.labels.exam_type')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\Action::make('approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (ExamRegistration $record) {
                        $service = app(ExamRegistrationService::class);
                        $service->approveRegistration($record, auth()->id());
                    })
                    ->visible(fn (ExamRegistration $record) => $record->status === 'submitted'),
                Actions\Action::make('reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('rejection_reason')
                            ->required()
                            ->label(t('railsky.training.labels.rejection_reason')),
                    ])
                    ->action(function (ExamRegistration $record, array $data) {
                        $service = app(ExamRegistrationService::class);
                        $service->rejectRegistration($record, auth()->id(), $data['rejection_reason']);
                    })
                    ->visible(fn (ExamRegistration $record) => $record->status === 'submitted'),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExamRegistrations::route('/'),
            'create' => Pages\CreateExamRegistration::route('/create'),
            'view' => Pages\ViewExamRegistration::route('/{record}'),
            'edit' => Pages\EditExamRegistration::route('/{record}/edit'),
        ];
    }
}
