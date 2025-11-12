<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\SecurityEventResource\Pages;
use App\Models\SecurityEvent;
use App\Models\Employee;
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
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;

class SecurityEventResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = SecurityEvent::class;
    protected static ?string $requiredModule = 'personal_management';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-exclamation-triangle";

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.security_event.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.security_event.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.security_event.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make('Security Event Details')
                    ->tabs([
                        Tabs\Tab::make('Grunddaten')
                            ->schema([
                                Section::make('Ereignis Information')
                                    ->schema([
                                        Forms\Components\TextInput::make('event_number')
                                            ->label('Ereignisnummer')
                                            ->helperText('Leer lassen für automatische Generierung (SE-YYYY-NNNN) oder manuell eingeben (z.B. externe Systemnummer)')
                                            ->placeholder('Automatisch generiert, wenn leer')
                                            ->unique(table: 'security_events', column: 'event_number', ignoreRecord: true)
                                            ->maxLength(255),
                                        Forms\Components\TextInput::make('title')
                                            ->label('Titel')
                                            ->required()
                                            ->maxLength(255),
                                        Forms\Components\Select::make('event_type_id')
                                            ->label('Ereignistyp')
                                            ->relationship('eventType', 'name')
                                            ->required(),
                                        Forms\Components\Select::make('severity_level_id')
                                            ->label('Schweregrad')
                                            ->relationship('severityLevel', 'name')
                                            ->required(),
                                        Forms\Components\Select::make('csm_classification')
                                            ->label('CSM Klassifizierung')
                                            ->options(SecurityEvent::CSM_CLASSIFICATIONS)
                                            ->required(),
                                        Forms\Components\Select::make('event_status_id')
                                            ->label('Status')
                                            ->relationship('eventStatus', 'name')
                                            ->required(),
                                    ])->columns(2),

                                Section::make('Zeit und Ort')
                                    ->schema([
                                        Forms\Components\DatePicker::make('occurrence_date')
                                            ->label('Ereignisdatum')
                                            ->required(),
                                        Forms\Components\TimePicker::make('occurrence_time')
                                            ->label('Ereigniszeit')
                                            ->required(),
                                        Forms\Components\TextInput::make('location')
                                            ->label('Ort')
                                            ->required()
                                            ->maxLength(255),
                                    ])->columns(3),
                            ]),

                        Tabs\Tab::make('Beschreibung')
                            ->schema([
                                Section::make('Ereignisbeschreibung')
                                    ->schema([
                                        Forms\Components\Textarea::make('description')
                                            ->label('Beschreibung')
                                            ->required()
                                            ->rows(5),
                                        Forms\Components\Textarea::make('immediate_actions_taken')
                                            ->label('Sofortmaßnahmen')
                                            ->rows(4),
                                    ]),
                            ]),

                        Tabs\Tab::make('Verantwortlichkeiten')
                            ->schema([
                                Section::make('Zuständigkeiten')
                                    ->schema([
                                        Forms\Components\Select::make('reported_by_employee_id')
                                            ->label('Gemeldet von')
                                            ->relationship('reportedByEmployee', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number'])
                                            ->required(),
                                        Forms\Components\Select::make('assigned_to_employee_id')
                                            ->label('Zugewiesen an')
                                            ->relationship('assignedToEmployee', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number']),
                                        Forms\Components\Toggle::make('follow_up_required')
                                            ->label('Nachverfolgung erforderlich')
                                            ->reactive(),
                                        Forms\Components\DatePicker::make('follow_up_date')
                                            ->label('Nachverfolgungsdatum')
                                            ->visible(fn (callable $get) => $get('follow_up_required')),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make('Untersuchung')
                            ->schema([
                                Section::make('Untersuchungsergebnisse')
                                    ->schema([
                                        Forms\Components\Textarea::make('investigation_findings')
                                            ->label('Untersuchungsergebnisse')
                                            ->rows(4),
                                        Forms\Components\Textarea::make('corrective_actions')
                                            ->label('Korrekturmaßnahmen')
                                            ->rows(4),
                                        Forms\Components\Textarea::make('preventive_actions')
                                            ->label('Präventivmaßnahmen')
                                            ->rows(4),
                                        Forms\Components\Repeater::make('witness_statements')
                                            ->label('Zeugenaussagen')
                                            ->schema([
                                                Forms\Components\TextInput::make('witness_name')
                                                    ->label('Zeugenname')
                                                    ->required(),
                                                Forms\Components\Textarea::make('statement')
                                                    ->label('Aussage')
                                                    ->required()
                                                    ->rows(3),
                                            ])
                                            ->columns(1)
                                            ->collapsible(),
                                    ]),
                            ]),

                        Tabs\Tab::make('Beteiligte Personen')
                            ->schema([
                                Section::make('Am Ereignis beteiligte Personen')
                                    ->schema([
                                        Forms\Components\Repeater::make('involved_persons')
                                            ->label('Beteiligte Personen')
                                            ->relationship('involvedPersons')
                                            ->schema([
                                                Forms\Components\Select::make('employee_id')
                                                    ->label('Person')
                                                    ->relationship('employee', 'last_name')
                                                    ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                                    ->searchable(['first_name', 'last_name', 'employee_number'])
                                                    ->required(),
                                                Forms\Components\Select::make('involvement_type')
                                                    ->label('Art der Beteiligung')
                                                    ->options([
                                                        'directly_involved' => 'Direkt beteiligt',
                                                        'witness' => 'Zeuge',
                                                        'affected' => 'Betroffen',
                                                        'responsible' => 'Verantwortlich',
                                                        'supervisor' => 'Aufsichtsperson',
                                                        'other' => 'Sonstige',
                                                    ])
                                                    ->required(),
                                                Forms\Components\Select::make('responsibility_level')
                                                    ->label('Verantwortungsgrad')
                                                    ->options([
                                                        'not_responsible' => 'Nicht verantwortlich',
                                                        'partially_responsible' => 'Teils verantwortlich',
                                                        'fully_responsible' => 'Voll verantwortlich',
                                                        'unknown' => 'Unbekannt/Wird ermittelt',
                                                    ])
                                                    ->default('unknown')
                                                    ->required(),
                                                Forms\Components\Textarea::make('role_description')
                                                    ->label('Rollenbeschreibung')
                                                    ->rows(2),
                                                Forms\Components\Textarea::make('actions_taken')
                                                    ->label('Ergriffene Maßnahmen')
                                                    ->rows(2),
                                                Forms\Components\Textarea::make('statement')
                                                    ->label('Aussage')
                                                    ->rows(3),
                                                Forms\Components\Toggle::make('statement_verified')
                                                    ->label('Aussage verifiziert'),
                                                Forms\Components\DateTimePicker::make('statement_date')
                                                    ->label('Datum der Aussage'),
                                                Forms\Components\Textarea::make('notes')
                                                    ->label('Notizen')
                                                    ->rows(2),
                                            ])
                                            ->columns(2)
                                            ->collapsible()
                                            ->cloneable()
                                            ->addActionLabel('Person hinzufügen'),
                                    ]),
                            ]),

                        Tabs\Tab::make('Abschluss')
                            ->schema([
                                Section::make('Ereignisabschluss')
                                    ->schema([
                                        Forms\Components\DateTimePicker::make('closed_at')
                                            ->label('Geschlossen am'),
                                        Forms\Components\Select::make('closed_by_employee_id')
                                            ->label('Geschlossen von')
                                            ->relationship('closedByEmployee', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                                            ->searchable(['first_name', 'last_name', 'employee_number']),
                                        Forms\Components\Repeater::make('investigation_notes')
                                            ->label('Untersuchungsnotizen')
                                            ->schema([
                                                Forms\Components\DateTimePicker::make('timestamp')
                                                    ->label('Zeitstempel')
                                                    ->default(now()),
                                                Forms\Components\TextInput::make('author')
                                                    ->label('Autor')
                                                    ->default(auth()->user()->name),
                                                Forms\Components\Textarea::make('note')
                                                    ->label('Notiz')
                                                    ->required()
                                                    ->rows(3),
                                            ])
                                            ->columns(1)
                                            ->collapsible(),
                                    ]),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('event_number')
                    ->label('Nr.')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label('Titel')
                    ->searchable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('eventType.name')
                    ->label('Typ'),
                Tables\Columns\TextColumn::make('severityLevel.name')
                    ->label('Schweregrad'),
                Tables\Columns\TextColumn::make('eventStatus.name')
                    ->label('Status'),
                Tables\Columns\TextColumn::make('occurrence_date')
                    ->label('Datum')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('assignedToEmployee.full_name')
                    ->label('Zugewiesen an')
                    ->getStateUsing(fn ($record) => $record->assignedToEmployee ? $record->assignedToEmployee->first_name . ' ' . $record->assignedToEmployee->last_name : '-'),
                Tables\Columns\IconColumn::make('follow_up_required')
                    ->label('Nachverfolgung')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt am')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('event_type_id')
                    ->label('Ereignistyp')
                    ->relationship('eventType', 'name'),
                Tables\Filters\SelectFilter::make('severity_level_id')
                    ->label('Schweregrad')
                    ->relationship('severityLevel', 'name'),
                Tables\Filters\SelectFilter::make('event_status_id')
                    ->label('Status')
                    ->relationship('eventStatus', 'name'),
                Tables\Filters\Filter::make('follow_up_overdue')
                    ->label('Überfällige Nachverfolgung')
                    ->query(fn (Builder $query): Builder => $query->where('follow_up_required', true)
                        ->where('follow_up_date', '<', now())
                        ->whereHas('eventStatus', fn ($q) => $q->where('is_final_status', false))),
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
            ->defaultSort('occurrence_date', 'desc');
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
            'index' => Pages\ListSecurityEvents::route('/'),
            'create' => Pages\CreateSecurityEvent::route('/create'),
            'view' => Pages\ViewSecurityEvent::route('/{record}'),
            'edit' => Pages\EditSecurityEvent::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }
}