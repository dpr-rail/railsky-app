<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\MedicalExaminationResource\Pages;
use App\Models\MedicalExamination;
use App\Models\Employee;
use App\Models\MedicalExaminationType;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Notifications\Notification;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class MedicalExaminationResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = MedicalExamination::class;
    protected static ?string $requiredModule = 'personal_management';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-clipboard-document-list";



    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.medical_examination.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.medical_examination.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.medical_examination.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Untersuchungsdetails')
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label('Mitarbeiter')
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                            ->searchable(['first_name', 'last_name', 'employee_number'])
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                if ($state && $get('medical_examination_type_id') && $get('examination_date')) {
                                    $employee = Employee::find($state);
                                    $examinationType = MedicalExaminationType::find($get('medical_examination_type_id'));

                                    if ($employee && $examinationType && $employee->birth_date) {
                                        $examDate = Carbon::parse($get('examination_date'));
                                        $ageAtExam = floor($employee->birth_date->diffInYears($examDate));

                                        $nextDate = $examinationType->getNextExaminationDate(
                                            $ageAtExam,
                                            $examDate,
                                            $employee->birth_date
                                        );
                                        $lastValidDay = $nextDate->copy()->subDay();
                                        $set('next_examination_date', $lastValidDay->format('Y-m-d'));
                                    }
                                }
                            }),
                        Forms\Components\Select::make('medical_examination_type_id')
                            ->label('Untersuchungstyp')
                            ->relationship('medicalExaminationType', 'name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->code} - {$record->name}")
                            ->searchable(['name', 'code'])
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                if ($state && $get('employee_id') && $get('examination_date')) {
                                    $employee = Employee::find($get('employee_id'));
                                    $examinationType = MedicalExaminationType::find($state);

                                    if ($employee && $examinationType && $employee->birth_date) {
                                        $examDate = Carbon::parse($get('examination_date'));
                                        $ageAtExam = floor($employee->birth_date->diffInYears($examDate));

                                        $nextDate = $examinationType->getNextExaminationDate($ageAtExam, $examDate, $employee->birth_date);
                                        $set('next_examination_date', $nextDate->format('Y-m-d'));
                                    }
                                }
                            }),
                        Forms\Components\DatePicker::make('examination_date')
                            ->label('Untersuchungsdatum')
                            ->required()
                            ->maxDate(today()) // Nicht in der Zukunft
                            ->reactive()
                            ->helperText(function (callable $get) {
                                if (!$get('employee_id') || !$get('examination_date') || !$get('medical_examination_type_id')) {
                                    return '';
                                }

                                $employee = Employee::find($get('employee_id'));
                                $examinationType = MedicalExaminationType::find($get('medical_examination_type_id'));

                                if (!$employee || !$examinationType || !$employee->birth_date) {
                                    return '';
                                }

                                $examDate = Carbon::parse($get('examination_date'));
                                $ageExact = $employee->birth_date->diffInYears($examDate);
                                $ageFloor = floor($ageExact);
                                $ageDisplay = $ageFloor; // Alter wird immer abgerundet angezeigt
                                $intervalMonths = $examinationType->getExaminationIntervalForAge($ageFloor);
                                $intervalYears = $intervalMonths / 12;

                                // Find which age rule applies and check for transitions
                                $requirements = $examinationType->age_requirements ?? [];
                                $applicableRule = '';
                                $isTransitionCase = false;

                                foreach ($requirements as $req) {
                                    if ($ageFloor >= ($req['min_age'] ?? 0) && $ageFloor <= ($req['max_age'] ?? 999)) {
                                        $minAge = $req['min_age'] ?? 0;
                                        $maxAge = $req['max_age'] ?? 999;

                                        // Check if there's a more restrictive rule coming soon
                                        $nextBirthdayAge = $ageFloor + 1;
                                        $hasMoreRestrictiveRule = false;
                                        foreach ($requirements as $nextReq) {
                                            if ($nextBirthdayAge >= ($nextReq['min_age'] ?? 0) &&
                                                ($nextReq['interval_months'] ?? 999) < $intervalMonths) {
                                                $hasMoreRestrictiveRule = true;
                                                break;
                                            }
                                        }

                                        if ($hasMoreRestrictiveRule && $ageExact > $ageFloor + 0.5) {
                                            $applicableRule = "Altersgruppe {$minAge}-{$maxAge} Jahre: alle {$intervalYears} Jahre (nächste Untersuchung früher wegen Übergang)";
                                            $isTransitionCase = true;
                                        } else {
                                            $applicableRule = "Altersgruppe {$minAge}-{$maxAge} Jahre: alle {$intervalYears} Jahre";
                                        }
                                        break;
                                    }
                                }

                                return "Mitarbeiter ist {$ageDisplay} Jahre alt (geb. {$employee->birth_date->format('d.m.Y')}). {$applicableRule}";
                            })
                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                if ($state && $get('employee_id') && $get('medical_examination_type_id')) {
                                    $employee = Employee::find($get('employee_id'));
                                    $examinationType = MedicalExaminationType::find($get('medical_examination_type_id'));

                                    if ($employee && $examinationType && $employee->birth_date) {
                                        $examDate = Carbon::parse($state);
                                        $ageAtExam = floor($employee->birth_date->diffInYears($examDate));

                                        $nextDate = $examinationType->getNextExaminationDate(
                                            $ageAtExam,
                                            $examDate,
                                            $employee->birth_date
                                        );
                                        $lastValidDay = $nextDate->copy()->subDay();
                                        $set('next_examination_date', $lastValidDay->format('Y-m-d'));
                                    }
                                }
                            }),
                        Forms\Components\DatePicker::make('next_examination_date')
                            ->label('Nächste Untersuchung bis einschl.')
                            ->required()
                            ->maxDate(function (callable $get) {
                                if (!$get('medical_examination_type_id') || !$get('employee_id') || !$get('examination_date')) {
                                    return null;
                                }

                                $employee = Employee::find($get('employee_id'));
                                $examinationType = MedicalExaminationType::find($get('medical_examination_type_id'));

                                if ($employee && $examinationType && $employee->birth_date) {
                                    $examDate = Carbon::parse($get('examination_date'));
                                    $ageAtExam = floor($employee->birth_date->diffInYears($examDate));

                                    $maxDate = $examinationType->getNextExaminationDate(
                                        $ageAtExam,
                                        $examDate,
                                        $employee->birth_date
                                    );
                                    return $maxDate->copy()->subDay(); // Letzter gültiger Tag
                                }

                                return null;
                            })
                            ->helperText(function (callable $get) {
                                if (!$get('medical_examination_type_id') || !$get('employee_id') || !$get('examination_date')) {
                                    return 'Wird automatisch berechnet. Kann früher gesetzt werden, aber nicht später als das Maximum.';
                                }

                                $employee = Employee::find($get('employee_id'));
                                $examinationType = MedicalExaminationType::find($get('medical_examination_type_id'));

                                if ($employee && $examinationType && $employee->birth_date) {
                                    $examDate = Carbon::parse($get('examination_date'));
                                    $ageAtExam = floor($employee->birth_date->diffInYears($examDate));

                                    $maxDate = $examinationType->getNextExaminationDate(
                                        $ageAtExam,
                                        $examDate,
                                        $employee->birth_date
                                    );
                                    $lastValidDay = $maxDate->copy()->subDay();
                                    return "Untersuchung muss bis einschl. {$lastValidDay->format('d.m.Y')} durchgeführt werden. Kann früher gesetzt werden.";
                                }

                                return 'Wird automatisch berechnet. Kann früher gesetzt werden, aber nicht später als das Maximum.';
                            })
                            ->rules([
                                function (callable $get) {
                                    return function (string $attribute, $value, \Closure $fail) use ($get) {
                                        if (!$value || !$get('medical_examination_type_id') || !$get('employee_id') || !$get('examination_date')) {
                                            return;
                                        }

                                        $employee = Employee::find($get('employee_id'));
                                        $examinationType = MedicalExaminationType::find($get('medical_examination_type_id'));

                                        if ($employee && $examinationType && $employee->birth_date) {
                                            $examDate = Carbon::parse($get('examination_date'));
                                            $ageAtExam = floor($employee->birth_date->diffInYears($examDate));

                                            $maxDate = $examinationType->getNextExaminationDate(
                                                $ageAtExam,
                                                $examDate,
                                                $employee->birth_date
                                            );

                                            $selectedDate = Carbon::parse($value);

                                            $lastValidDay = $maxDate->copy()->subDay();
                                            if ($selectedDate->isAfter($lastValidDay)) {
                                                $fail("Das Datum darf nicht später als {$lastValidDay->format('d.m.Y')} sein (Untersuchung muss bis einschließlich an diesem Tag durchgeführt werden).");
                                            }
                                        }
                                    };
                                }
                            ])
                            ->reactive(),
                        Forms\Components\Select::make('result')
                            ->label('Ergebnis')
                            ->options([
                                'fit' => 'Tauglich',
                                'fit_with_restrictions' => 'Tauglich mit Einschränkungen',
                                'temporarily_unfit' => 'Vorübergehend untauglich',
                                'unfit' => 'Untauglich',
                            ])
                            ->required()
                            ->reactive(),
                        Forms\Components\Textarea::make('restrictions')
                            ->label('Einschränkungen')
                            ->visible(fn ($get) => in_array($get('result'), ['fit_with_restrictions', 'temporarily_unfit']))
                            ->rows(3),
                        Forms\Components\TextInput::make('examining_doctor')
                            ->label('Untersuchungsarzt')
                            ->required(),
                        Forms\Components\TextInput::make('certificate_number')
                            ->label('Zertifikatsnummer'),
                        Forms\Components\FileUpload::make('document_path')
                            ->label('Untersuchungsbericht')
                            ->directory('medical-examinations')
                            ->acceptedFileTypes(['application/pdf']),
                        Forms\Components\Textarea::make('notes')
                            ->label('Notizen')
                            ->rows(3),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label('Personalnummer')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('employee.first_name')
                    ->label('Vorname')
                    ->searchable(),
                Tables\Columns\TextColumn::make('employee.last_name')
                    ->label('Nachname')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('examination_type_name')
                    ->label('Untersuchungstyp')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('examination_date')
                    ->label('Untersuchung')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('next_examination_date')
                    ->label('Nächste Untersuchung')
                    ->date()
                    ->sortable()
                    ->color(fn ($record) => match (true) {
                        $record->next_examination_date->isPast() => 'danger',
                        $record->next_examination_date->diffInDays() <= 60 => 'warning',
                        default => 'success'
                    }),
                Tables\Columns\BadgeColumn::make('result')
                    ->label('Ergebnis')
                    ->colors([
                        'success' => 'fit',
                        'warning' => 'fit_with_restrictions',
                        'danger' => ['temporarily_unfit', 'unfit'],
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'fit' => 'Tauglich',
                        'fit_with_restrictions' => 'Tauglich mit Einschränkungen',
                        'temporarily_unfit' => 'Vorübergehend untauglich',
                        'unfit' => 'Untauglich',
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('examining_doctor')
                    ->label('Arzt')
                    ->searchable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('medical_examination_type_id')
                    ->label('Untersuchungstyp')
                    ->relationship('medicalExaminationType', 'name')
                    ->searchable(),
                Tables\Filters\SelectFilter::make('result')
                    ->label('Ergebnis')
                    ->options([
                        'fit' => 'Tauglich',
                        'fit_with_restrictions' => 'Tauglich mit Einschränkungen',
                        'temporarily_unfit' => 'Vorübergehend untauglich',
                        'unfit' => 'Untauglich',
                    ]),
                Tables\Filters\Filter::make('due_soon')
                    ->label('Fällig in den nächsten 60 Tagen')
                    ->query(fn (Builder $query): Builder => $query->whereBetween('next_examination_date', [now(), now()->addDays(60)])),
                Tables\Filters\Filter::make('overdue')
                    ->label('Überfällig')
                    ->query(fn (Builder $query): Builder => $query->where('next_examination_date', '<', now())),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\Action::make('schedule_next')
                    ->label('Nächste planen')
                    ->icon('heroicon-o-calendar-days')
                    ->color('success')
                    ->visible(fn ($record) => $record->next_examination_date->isPast())
                    ->form([
                        Forms\Components\DatePicker::make('new_examination_date')
                            ->label('Neues Untersuchungsdatum')
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $employee = $record->employee;
                        $nextExamDate = $record->medicalExaminationType->getNextExaminationDate(
                            $employee->age ?? 30,
                            Carbon::parse($data['new_examination_date'])
                        );

                        MedicalExamination::create([
                            'employee_id' => $record->employee_id,
                            'medical_examination_type_id' => $record->medical_examination_type_id,
                            'examination_date' => $data['new_examination_date'],
                            'next_examination_date' => $nextExamDate,
                            'result' => 'fit',
                            'examining_doctor' => $record->examining_doctor,
                        ]);

                        Notification::make()
                            ->title('Neue Untersuchung geplant')
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('next_examination_date', 'asc');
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
            'index' => Pages\ListMedicalExaminations::route('/'),
            'create' => Pages\CreateMedicalExamination::route('/create'),
            'edit' => Pages\EditMedicalExamination::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }

    public static function getNavigationBadge(): ?string
    {
        $overdueCount = static::getEloquentQuery()
            ->where('next_examination_date', '<', now())
            ->count();

        return $overdueCount > 0 ? (string) $overdueCount : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return static::getNavigationBadge() ? 'danger' : null;
    }
}