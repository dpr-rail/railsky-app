<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ExamSessionResource\Pages;
use App\Filament\Admin\Resources\ExamSessionResource\RelationManagers;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\ExamSession;
use App\Services\ExamSessionService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ExamSessionResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = ExamSession::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-calendar-days';

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.exam_organization');
    }

    protected static ?int $navigationSort = 11;

    public static function getNavigationLabel(): string
    {
        return __('railsky.training.resources.exam_session.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.training.resources.exam_session.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.training.resources.exam_session.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Session Information')
                    ->schema([
                        Forms\Components\Select::make('exam_registration_id')
                            ->relationship('examRegistration', 'id')
                            ->label('Registration')
                            ->required()
                            ->searchable()
                            ->getOptionLabelFromRecordUsing(function ($record) {
                                $employee = $record->employee;
                                $examType = $record->examType;

                                return "{$employee->first_name} {$employee->last_name} - {$examType->name}";
                            }),

                        Forms\Components\DateTimePicker::make('scheduled_date')
                            ->required()
                            ->label('Scheduled Date & Time')
                            ->minDate(now()),

                        Forms\Components\TextInput::make('location')
                            ->maxLength(255)
                            ->label('Location'),

                        Forms\Components\Select::make('status')
                            ->options([
                                'scheduled' => 'Scheduled',
                                'in_progress' => 'In Progress',
                                'completed' => 'Completed',
                                'cancelled' => 'Cancelled',
                            ])
                            ->default('scheduled')
                            ->required(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('examRegistration.employee.first_name')
                    ->label('Candidate')
                    ->formatStateUsing(function ($record) {
                        $employee = $record->examRegistration->employee;

                        return "{$employee->first_name} {$employee->last_name}";
                    })
                    ->searchable(['employees.first_name', 'employees.last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('examRegistration.examType.name')
                    ->label('Exam Type')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('scheduled_date')
                    ->dateTime()
                    ->sortable()
                    ->label('Scheduled'),

                Tables\Columns\TextColumn::make('location')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('examiners_count')
                    ->counts('examiners')
                    ->label('Examiners')
                    ->badge(),

                Tables\Columns\IconColumn::make('has_conflicts')
                    ->label('Conflicts')
                    ->boolean()
                    ->getStateUsing(fn ($record) => $record->hasConflicts())
                    ->trueColor('danger')
                    ->falseColor('success'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'scheduled' => 'info',
                        'in_progress' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'scheduled' => 'Scheduled',
                        'in_progress' => 'In Progress',
                        'completed' => 'Completed',
                        'cancelled' => 'Cancelled',
                    ]),

                Tables\Filters\Filter::make('upcoming')
                    ->query(fn ($query) => $query->where('scheduled_date', '>', now()))
                    ->label('Upcoming Only'),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\Action::make('start')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (ExamSession $record) {
                        $service = app(ExamSessionService::class);
                        $service->startSession($record);
                    })
                    ->visible(fn (ExamSession $record) => $record->status === 'scheduled'),
                Actions\Action::make('cancel')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->required()
                            ->label('Cancellation Reason'),
                    ])
                    ->action(function (ExamSession $record, array $data) {
                        $service = app(ExamSessionService::class);
                        $service->cancelSession($record, $data['reason']);
                    })
                    ->visible(fn (ExamSession $record) => in_array($record->status, ['scheduled', 'in_progress'])),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('scheduled_date', 'asc');
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ExaminersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExamSessions::route('/'),
            'create' => Pages\CreateExamSession::route('/create'),
            'view' => Pages\ViewExamSession::route('/{record}'),
            'edit' => Pages\EditExamSession::route('/{record}/edit'),
        ];
    }
}
