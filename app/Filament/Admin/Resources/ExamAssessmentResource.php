<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ExamAssessmentResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\ExamAssessment;
use App\Models\ExamAssessmentForm;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ExamAssessmentResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected static ?string $model = ExamAssessment::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-document-text';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 12;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.exam_organization');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.training.resources.exam_assessment.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.training.resources.exam_assessment.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.training.resources.exam_assessment.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.training.sections.assessment_information'))
                    ->schema([
                        Forms\Components\Select::make('exam_session_id')
                            ->relationship('examSession', 'id')
                            ->label(t('railsky.training.labels.exam_session'))
                            ->required()
                            ->searchable()
                            // The examiner dashboard links here with ?session_id=...
                            ->default(fn () => request()->query('session_id'))
                            ->getOptionLabelFromRecordUsing(function ($record) {
                                $employee = $record->examRegistration->employee;
                                $date = $record->scheduled_date->format('d.m.Y');

                                return "{$employee->first_name} {$employee->last_name} - {$date}";
                            }),

                        Forms\Components\Select::make('exam_assessment_form_id')
                            ->relationship('assessmentForm', 'name')
                            ->label(t('railsky.training.labels.assessment_form'))
                            ->required(),

                        Forms\Components\Select::make('result')
                            ->options([
                                'pending' => __('railsky.status.pending'),
                                'passed' => __('railsky.training.status.passed'),
                                'failed' => __('railsky.training.status.failed'),
                            ])
                            ->default('pending')
                            ->required(),

                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => __('railsky.training.status.draft'),
                                'submitted' => __('railsky.training.status.submitted'),
                                'pending_examiner_approval' => __('railsky.training.status.pending_examiner_approval'),
                                'pending_manager_approval' => __('railsky.training.status.pending_manager_approval'),
                                'approved' => __('railsky.training.status.approved'),
                                'rejected' => __('railsky.training.status.rejected'),
                            ])
                            ->default('draft')
                            ->required()
                            ->disabled(),
                    ])
                    ->columns(2),

                Section::make(__('railsky.training.sections.assessment_data'))
                    ->schema([
                        Forms\Components\KeyValue::make('assessment_data')
                            ->label(t('railsky.training.labels.assessment_form_responses'))
                            ->addActionLabel(__('railsky.training.actions.add_field'))
                            ->reorderable(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('examSession.examRegistration.employee.first_name')
                    ->label(t('railsky.training.labels.candidate'))
                    ->formatStateUsing(function ($record) {
                        $employee = $record->examSession->examRegistration->employee;

                        return "{$employee->first_name} {$employee->last_name}";
                    })
                    ->searchable(['employees.first_name', 'employees.last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('examSession.examRegistration.examType.name')
                    ->label(t('railsky.training.labels.exam_type'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('examSession.scheduled_date')
                    ->label(t('railsky.training.labels.exam_date'))
                    ->dateTime()
                    ->sortable(),

                Tables\Columns\TextColumn::make('result')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'passed' => 'success',
                        'failed' => 'danger',
                        'pending' => 'warning',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'submitted' => 'info',
                        'pending_examiner_approval' => 'warning',
                        'pending_manager_approval' => 'warning',
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('approvals')
                    ->label(t('railsky.training.labels.approvals'))
                    ->formatStateUsing(function ($record) {
                        $total = $record->approvals()->count();
                        $approved = $record->approvals()->where('status', 'approved')->count();

                        return "{$approved}/{$total}";
                    }),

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
                        'pending_examiner_approval' => __('railsky.training.status.pending_examiner'),
                        'pending_manager_approval' => __('railsky.training.status.pending_manager'),
                        'approved' => __('railsky.training.status.approved'),
                        'rejected' => __('railsky.training.status.rejected'),
                    ]),

                Tables\Filters\SelectFilter::make('result')
                    ->options([
                        'pending' => __('railsky.status.pending'),
                        'passed' => __('railsky.training.status.passed'),
                        'failed' => __('railsky.training.status.failed'),
                    ]),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make()
                    ->visible(fn (ExamAssessment $record) => $record->isEditable()),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * Sets `result` from the assessment form's passing criteria (the same rules
     * the mobile app and its API use), so it cannot be entered by hand.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function withDerivedResult(array $data): array
    {
        $form = isset($data['exam_assessment_form_id'])
            ? ExamAssessmentForm::find($data['exam_assessment_form_id'])
            : null;

        if ($form) {
            $data['result'] = $form->evaluateResult((array) ($data['assessment_data'] ?? []));
        }

        return $data;
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExamAssessments::route('/'),
            'create' => Pages\CreateExamAssessment::route('/create'),
            'view' => Pages\ViewExamAssessment::route('/{record}'),
            'edit' => Pages\EditExamAssessment::route('/{record}/edit'),
        ];
    }
}
