<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Filament\Admin\Resources\AuthorityReportSettingResource\Pages;
use App\Models\AuthorityReportSetting;
use Filament\Forms;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions;
use Illuminate\Support\Facades\Auth;
use BackedEnum;
use UnitEnum;
use App\Services\PdfFormFieldExtractorService;

class AuthorityReportSettingResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = AuthorityReportSetting::class;
    protected static ?string $requiredModule = 'personal_management';
    protected static ?string $requiredFeature = 'personal_drivermanagement';

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static UnitEnum|string|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'Behördenmeldungen - Einstellungen';

    protected static ?int $navigationSort = 99;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Behördeneinstellungen')
                    ->description('Konfigurieren Sie die Einstellungen für Behördenmeldungen')
                    ->schema([
                        Forms\Components\TextInput::make('authority_email')
                            ->label('Email-Adresse der Behörde')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->helperText('Alle Behördenmeldungen werden an diese Email-Adresse gesendet.'),

                        Forms\Components\TextInput::make('competence_check_interval_months')
                            ->label('Intervall für Überprüfung der Fachkenntnisse (Monate)')
                            ->numeric()
                            ->required()
                            ->default(36)
                            ->minValue(1)
                            ->maxValue(120)
                            ->suffix('Monate')
                            ->helperText('Minimaler Abstand zwischen zwei Überprüfungsmeldungen'),

                        Forms\Components\TextInput::make('retention_period_years')
                            ->label('Aufbewahrungsfrist (Jahre)')
                            ->numeric()
                            ->required()
                            ->default(10)
                            ->minValue(1)
                            ->maxValue(50)
                            ->suffix('Jahre')
                            ->helperText('Wie lange sollen Meldungen archiviert werden?'),
                    ])
                    ->columns(1),

                Section::make('Ansprechperson im Unternehmen')
                    ->description('Diese Daten können in PDF-Formularen verwendet werden (alle Felder optional)')
                    ->schema([
                        Forms\Components\TextInput::make('contact_person_first_name')
                            ->label('Vorname')
                            ->maxLength(100),

                        Forms\Components\TextInput::make('contact_person_last_name')
                            ->label('Nachname')
                            ->maxLength(100),

                        Forms\Components\TextInput::make('contact_person_phone')
                            ->label('Telefon')
                            ->tel()
                            ->maxLength(50),

                        Forms\Components\TextInput::make('contact_person_mobile')
                            ->label('Handy')
                            ->tel()
                            ->maxLength(50),

                        Forms\Components\TextInput::make('contact_person_fax')
                            ->label('Fax')
                            ->maxLength(50),

                        Forms\Components\TextInput::make('contact_person_email')
                            ->label('E-Mail')
                            ->email()
                            ->maxLength(255),
                    ])
                    ->columns(2)
                    ->collapsed(),

                Section::make('PDF-Vorlagen mit AcroForms')
                    ->description('Laden Sie PDF-Vorlagen mit ausfüllbaren Formularfeldern (AcroForms) hoch. Die Felder werden automatisch mit Mitarbeiterdaten gefüllt.')
                    ->schema([
                        Forms\Components\FileUpload::make('employment_declaration_template')
                            ->label('Vorlage: Beschäftigungserklärung (Start/Ende)')
                            ->disk('local')
                            ->directory('authority-templates')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240)
                            ->helperText('PDF mit AcroForms für Beschäftigungsbeginn und -ende. Max. 10 MB. Nach dem Upload nutzen Sie die Action "📋 Beschäftigungserklärung" in der Tabelle, um die Felder zuzuordnen.')
                            ->downloadable()
                            ->openable()
                            ->previewable(false),

                        Forms\Components\Hidden::make('employment_declaration_field_mapping'),

                        Forms\Components\FileUpload::make('competence_check_template')
                            ->label('Vorlage: Fachkenntnisüberprüfung')
                            ->disk('local')
                            ->directory('authority-templates')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240)
                            ->helperText('PDF mit AcroForms für Fachkenntnisüberprüfung. Max. 10 MB. Nach dem Upload nutzen Sie die Action "📋 Fachkenntnisüberprüfung" in der Tabelle.')
                            ->downloadable()
                            ->openable()
                            ->previewable(false),

                        Forms\Components\Hidden::make('competence_check_field_mapping'),

                        Forms\Components\FileUpload::make('certificate_proof_template')
                            ->label('Vorlage: Nachweis Zusatzbescheinigung')
                            ->disk('local')
                            ->directory('authority-templates')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240)
                            ->helperText('PDF mit AcroForms für Nachweis der Zusatzbescheinigung. Max. 10 MB. Nach dem Upload nutzen Sie die Action "📋 Zusatzbescheinigung" in der Tabelle.')
                            ->downloadable()
                            ->openable()
                            ->previewable(false),

                        Forms\Components\Hidden::make('certificate_proof_field_mapping'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('authority_email')
                    ->label('Behörden-Email')
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('competence_check_interval_months')
                    ->label('Überprüfungsintervall')
                    ->formatStateUsing(fn ($state) => $state . ' Monate')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('interval_description')
                    ->label('Beschreibung')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('retention_period_years')
                    ->label('Aufbewahrungsfrist')
                    ->formatStateUsing(fn ($state) => $state . ' Jahre')
                    ->badge()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Zuletzt geändert')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\Action::make('configure_employment_mapping')
                    ->label('📋 Beschäftigungserklärung')
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('info')
                    ->visible(fn ($record) => !empty($record->employment_declaration_template) && file_exists(storage_path('app/private/' . $record->employment_declaration_template)))
                    ->url(fn ($record) => route('filament.admin.resources.authority-report-settings.field-mapping', [
                        'record' => $record->id,
                        'type' => 'employment_declaration',
                    ])),
                Actions\Action::make('configure_competence_mapping')
                    ->label('📋 Fachkenntnisüberprüfung')
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('info')
                    ->visible(fn ($record) => !empty($record->competence_check_template) && file_exists(storage_path('app/private/' . $record->competence_check_template)))
                    ->url(fn ($record) => route('filament.admin.resources.authority-report-settings.field-mapping', [
                        'record' => $record->id,
                        'type' => 'competence_check',
                    ])),
                Actions\Action::make('configure_certificate_mapping')
                    ->label('📋 Zusatzbescheinigung')
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('info')
                    ->visible(fn ($record) => !empty($record->certificate_proof_template) && file_exists(storage_path('app/private/' . $record->certificate_proof_template)))
                    ->url(fn ($record) => route('filament.admin.resources.authority-report-settings.field-mapping', [
                        'record' => $record->id,
                        'type' => 'certificate_proof',
                    ])),
            ])
            ->bulkActions([
                // No bulk actions for single-record resource
            ])
            ->emptyStateHeading('Keine Einstellungen vorhanden')
            ->emptyStateDescription('Erstellen Sie die Einstellungen für Behördenmeldungen')
            ->emptyStateActions([
                Actions\CreateAction::make()
                    ->label('Einstellungen erstellen'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAuthorityReportSettings::route('/'),
            'field-mapping' => Pages\FieldMapping::route('/{record}/field-mapping/{type}'),
        ];
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        return parent::getEloquentQuery();
    }

    public static function canCreate(): bool
    {
        // Nur erlauben, wenn keine Settings existieren (global, ohne Tenant)
        return !AuthorityReportSetting::exists();
    }

    public static function getNavigationBadge(): ?string
    {
        $hasSettings = AuthorityReportSetting::exists();
        return $hasSettings ? null : '!';
    }


    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
