<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ExamAssessmentResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\ExamAssessment;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use UnitEnum;

class ExamAssessmentResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = ExamAssessment::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Exam Organization';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected static ?int $navigationSort = 12;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Assessment Information')
                    ->schema([
                        Forms\Components\Select::make('exam_session_id')
                            ->relationship('examSession', 'id')
                            ->label('Exam Session')
                            ->required()
                            ->searchable()
                            ->getOptionLabelFromRecordUsing(function ($record) {
                                $employee = $record->examRegistration->employee;
                                $date = $record->scheduled_date->format('d.m.Y');

                                return "{$employee->first_name} {$employee->last_name} - {$date}";
                            }),

                        Forms\Components\Select::make('exam_assessment_form_id')
                            ->relationship('assessmentForm', 'name')
                            ->label('Assessment Form')
                            ->required(),

                        Forms\Components\Select::make('result')
                            ->options([
                                'pending' => 'Pending',
                                'passed' => 'Passed',
                                'failed' => 'Failed',
                            ])
                            ->default('pending')
                            ->required(),

                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => 'Draft',
                                'submitted' => 'Submitted',
                                'pending_examiner_approval' => 'Pending Examiner Approval',
                                'pending_manager_approval' => 'Pending Manager Approval',
                                'approved' => 'Approved',
                                'rejected' => 'Rejected',
                            ])
                            ->default('draft')
                            ->required()
                            ->disabled(),
                    ])
                    ->columns(2),

                Section::make('Assessment Data')
                    ->schema([
                        Forms\Components\KeyValue::make('assessment_data')
                            ->label('Assessment Form Responses')
                            ->addActionLabel('Add Field')
                            ->reorderable(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('examSession.examRegistration.employee.first_name')
                    ->label('Candidate')
                    ->formatStateUsing(function ($record) {
                        $employee = $record->examSession->examRegistration->employee;

                        return "{$employee->first_name} {$employee->last_name}";
                    })
                    ->searchable(['employees.first_name', 'employees.last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('examSession.examRegistration.examType.name')
                    ->label('Exam Type')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('examSession.scheduled_date')
                    ->label('Exam Date')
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
                    ->label('Approvals')
                    ->formatStateUsing(function ($record) {
                        $total = $record->approvals()->count();
                        $approved = $record->approvals()->where('approved', true)->count();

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
                        'draft' => 'Draft',
                        'submitted' => 'Submitted',
                        'pending_examiner_approval' => 'Pending Examiner',
                        'pending_manager_approval' => 'Pending Manager',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ]),

                Tables\Filters\SelectFilter::make('result')
                    ->options([
                        'pending' => 'Pending',
                        'passed' => 'Passed',
                        'failed' => 'Failed',
                    ]),
            ])
            ->actions([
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
