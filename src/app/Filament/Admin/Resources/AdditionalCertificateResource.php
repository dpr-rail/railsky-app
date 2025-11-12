<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\AdditionalCertificateResource\Pages;
use App\Models\Employee;
use App\Models\QualificationType;
use App\Models\EmployeeQualification;
use App\Models\AdditionalCertificate;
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

class AdditionalCertificateResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = AdditionalCertificate::class;
    protected static ?string $requiredModule = 'personal_management';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-document-text";

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.additional_certificate.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.additional_certificate.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.additional_certificate.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make('Zusatzbescheinigung')
                    ->tabs([
                        Tabs\Tab::make('Grunddaten')
                            ->schema([
                                Section::make('Mitarbeiter und Zertifikat')
                                    ->schema([
                                        Forms\Components\Select::make('employee_id')
                                            ->label('Mitarbeiter')
                                            ->relationship('employee', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) =>
                                                "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                            )
                                            ->searchable(['employee_number', 'first_name', 'last_name'])
                                            ->required(),
                                        Forms\Components\TextInput::make('certificate_number')
                                            ->label('Zertifikatsnummer')
                                            ->maxLength(255),
                                        Forms\Components\DatePicker::make('issue_date')
                                            ->label('Ausstellungsdatum')
                                            ->required()
                                            ->default(now()),
                                        Forms\Components\DatePicker::make('expiry_date')
                                            ->label('Ablaufdatum'),
                                        Forms\Components\TextInput::make('issuing_authority')
                                            ->label('Ausstellende Behörde')
                                            ->maxLength(255),
                                        Forms\Components\Placeholder::make('status_display')
                                            ->label('Status')
                                            ->content(fn ($record) => $record ? AdditionalCertificate::STATUSES[$record->status] ?? $record->status : 'In Bearbeitung')
                                            ->helperText('Der Status kann nur über die Aktions-Buttons geändert werden.'),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make('Klassen-Berechtigung')
                            ->schema([
                                Section::make('Fahrzeugklassen')
                                    ->schema([
                                        Forms\Components\Toggle::make('has_class_a')
                                            ->label('Klasse A')
                                            ->default(false),
                                        Forms\Components\Select::make('class_b_type')
                                            ->label('Klasse B-Variante')
                                            ->options(AdditionalCertificate::CLASS_B_TYPES)
                                            ->nullable()
                                            ->helperText(__('railsky.help.b_class_selection')),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make('Sprachkenntnisse')
                            ->schema([
                                Section::make('Sprachen')
                                    ->schema([
                                        Forms\Components\CheckboxList::make('languageSkills')
                                            ->label('Sprachkenntnisse')
                                            ->relationship('languageSkills', 'language')
                                            ->searchable()
                                            ->bulkToggleable()
                                            ->getOptionLabelFromRecordUsing(fn ($record) =>
                                                "{$record->language}: {$record->level}"
                                            )
                                            ->helperText(__('railsky.help.select_language_skills')),
                                    ]),
                            ]),

                        Tabs\Tab::make('Zusätzliche Angaben')
                            ->schema([
                                Section::make('Weitere Informationen')
                                    ->schema([
                                        Forms\Components\Textarea::make('additional_information')
                                            ->label('Zusätzliche Angaben')
                                            ->rows(4)
                                            ->maxLength(65535),
                                        Forms\Components\Textarea::make('restrictions')
                                            ->label('Einschränkungen')
                                            ->rows(4)
                                            ->maxLength(65535),
                                        Forms\Components\Textarea::make('notes')
                                            ->label('Interne Notizen')
                                            ->rows(3)
                                            ->maxLength(65535),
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
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label('Mitarbeiter-Nr.')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label('Mitarbeiter')
                    ->getStateUsing(fn ($record) =>
                        "{$record->employee->first_name} {$record->employee->last_name}"
                    )
                    ->searchable(['employee.first_name', 'employee.last_name']),
                Tables\Columns\TextColumn::make('certificate_number')
                    ->label('Zertifikatsnummer')
                    ->searchable()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('classes_display')
                    ->label('Klassen')
                    ->getStateUsing(fn ($record) => $record->classes_display)
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('languageSkills')
                    ->label('Sprachen')
                    ->getStateUsing(fn ($record) =>
                        $record->languageSkills->map(fn ($skill) =>
                            "{$skill->language}: {$skill->level}"
                        )->join(', ')
                    )
                    ->limit(50)
                    ->placeholder('-'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'gray' => 'in_progress',
                        'success' => 'valid',
                        'warning' => 'expiring',
                        'danger' => 'expired',
                        'secondary' => 'suspended',
                        'danger' => 'revoked',
                    ])
                    ->formatStateUsing(fn ($state) => AdditionalCertificate::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label('Gültig bis')
                    ->date()
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(AdditionalCertificate::STATUSES),
                Tables\Filters\Filter::make('has_class_a')
                    ->label('Hat Klasse A')
                    ->query(fn (Builder $query): Builder =>
                        $query->where('has_class_a', true)
                    ),
                Tables\Filters\SelectFilter::make('class_b_type')
                    ->label('Klasse B-Typ')
                    ->options(AdditionalCertificate::CLASS_B_TYPES),
                Tables\Filters\Filter::make('expiring_soon')
                    ->label('Läuft bald ab')
                    ->query(fn (Builder $query): Builder =>
                        $query->expiring()
                    ),
            ])
            ->actions([
                Actions\Action::make('generate_preview')
                    ->label('Vorschau')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->url(fn ($record) => route('additional-certificate.generate-preview', ['employee' => $record->employee_id]))
                    ->openUrlInNewTab(),

                Actions\Action::make('generate_certificate')
                    ->label('Ausgabe')
                    ->icon('heroicon-o-document-check')
                    ->color('success')
                    ->url(fn ($record) => route('additional-certificate.generate', ['employee' => $record->employee_id]))
                    ->openUrlInNewTab()
                    ->visible(fn ($record) => in_array($record->status, ['in_progress', null])),

                Actions\Action::make('suspend')
                    ->label('Aussetzen')
                    ->icon('heroicon-o-pause')
                    ->color('warning')
                    ->form([
                        Forms\Components\Textarea::make('suspension_reason')
                            ->label('Begründung für Aussetzung')
                            ->required()
                            ->rows(4)
                            ->helperText('Bitte geben Sie einen ausführlichen Grund für die Aussetzung an.'),
                    ])
                    ->action(function ($record, array $data) {
                        $timestamp = now()->format('Y-m-d H:i:s');
                        $reason = "[{$timestamp}] AUSGESETZT: " . $data['suspension_reason'];

                        // Append to existing notes or create new
                        $existingNotes = $record->notes ? $record->notes . "\n\n" : '';

                        $record->update([
                            'status' => 'suspended',
                            'notes' => $existingNotes . $reason,
                        ]);
                    })
                    ->visible(fn ($record) => $record->status === 'valid'),

                Actions\Action::make('revoke')
                    ->label('Widerrufen')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('revocation_reason')
                            ->label('Begründung für Widerruf')
                            ->required()
                            ->rows(4)
                            ->helperText('Bitte geben Sie einen ausführlichen Grund für den Widerruf an.'),
                    ])
                    ->action(function ($record, array $data) {
                        $timestamp = now()->format('Y-m-d H:i:s');
                        $reason = "[{$timestamp}] WIDERRUFEN: " . $data['revocation_reason'];

                        // Append to existing notes or create new
                        $existingNotes = $record->notes ? $record->notes . "\n\n" : '';

                        $record->update([
                            'status' => 'revoked',
                            'notes' => $existingNotes . $reason,
                        ]);
                    })
                    ->visible(fn ($record) => $record->status === 'valid'),

                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->visible(fn ($record) => !in_array($record->status, ['valid'])),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('issue_date', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAdditionalCertificates::route('/'),
            'create' => Pages\CreateAdditionalCertificate::route('/create'),
            'view' => Pages\ViewAdditionalCertificate::route('/{record}'),
            'edit' => Pages\EditAdditionalCertificate::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['employee', 'languageSkills']);
    }
}