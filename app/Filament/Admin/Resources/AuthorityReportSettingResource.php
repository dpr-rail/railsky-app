<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AuthorityReportSettingResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\AuthorityReportSetting;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuthorityReportSettingResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'personal_drivermanagement';

    protected static ?string $model = AuthorityReportSetting::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $navigationLabel = null;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.administration');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.admin.authority_report_settings.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.admin.authority_report_settings.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.admin.authority_report_settings.plural_label');
    }

    protected static ?int $navigationSort = 99;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.admin.authority_report_settings.sections.authority_settings'))
                    ->description(t('railsky.admin.authority_report_settings.sections.authority_settings_description'))
                    ->schema([
                        Forms\Components\TextInput::make('authority_email')
                            ->label(t('railsky.admin.authority_report_settings.fields.authority_email'))
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->helperText(t('railsky.admin.authority_report_settings.fields.authority_email_help')),

                        Forms\Components\TextInput::make('competence_check_interval_months')
                            ->label(t('railsky.admin.authority_report_settings.fields.competence_check_interval'))
                            ->numeric()
                            ->required()
                            ->default(36)
                            ->minValue(1)
                            ->maxValue(120)
                            ->suffix(__('railsky.labels.months'))
                            ->helperText(t('railsky.admin.authority_report_settings.fields.competence_check_interval_help')),

                        Forms\Components\TextInput::make('retention_period_years')
                            ->label(t('railsky.admin.authority_report_settings.fields.retention_period'))
                            ->numeric()
                            ->required()
                            ->default(10)
                            ->minValue(1)
                            ->maxValue(50)
                            ->suffix(__('railsky.labels.years'))
                            ->helperText(t('railsky.admin.authority_report_settings.fields.retention_period_help')),
                    ])
                    ->columns(1),

                Section::make(__('railsky.admin.authority_report_settings.sections.contact_person'))
                    ->description(t('railsky.admin.authority_report_settings.sections.contact_person_description'))
                    ->schema([
                        Forms\Components\TextInput::make('contact_person_first_name')
                            ->label(t('railsky.labels.first_name'))
                            ->maxLength(100),

                        Forms\Components\TextInput::make('contact_person_last_name')
                            ->label(t('railsky.labels.last_name'))
                            ->maxLength(100),

                        Forms\Components\TextInput::make('contact_person_phone')
                            ->label(t('railsky.labels.phone'))
                            ->tel()
                            ->maxLength(50),

                        Forms\Components\TextInput::make('contact_person_mobile')
                            ->label(t('railsky.labels.mobile'))
                            ->tel()
                            ->maxLength(50),

                        Forms\Components\TextInput::make('contact_person_fax')
                            ->label(t('railsky.admin.authority_report_settings.fields.fax'))
                            ->maxLength(50),

                        Forms\Components\TextInput::make('contact_person_email')
                            ->label(t('railsky.fields.email'))
                            ->email()
                            ->maxLength(255),
                    ])
                    ->columns(2)
                    ->collapsed(),

                Section::make(__('railsky.admin.authority_report_settings.sections.pdf_templates'))
                    ->description(t('railsky.admin.authority_report_settings.sections.pdf_templates_description'))
                    ->schema([
                        Forms\Components\FileUpload::make('employment_declaration_template')
                            ->label(t('railsky.admin.authority_report_settings.fields.employment_declaration_template'))
                            ->disk('local')
                            ->directory('authority-templates')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240)
                            ->helperText(t('railsky.admin.authority_report_settings.fields.employment_declaration_template_help'))
                            ->downloadable()
                            ->openable()
                            ->previewable(false),

                        Forms\Components\Hidden::make('employment_declaration_field_mapping'),

                        Forms\Components\FileUpload::make('competence_check_template')
                            ->label(t('railsky.admin.authority_report_settings.fields.competence_check_template'))
                            ->disk('local')
                            ->directory('authority-templates')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240)
                            ->helperText(t('railsky.admin.authority_report_settings.fields.competence_check_template_help'))
                            ->downloadable()
                            ->openable()
                            ->previewable(false),

                        Forms\Components\Hidden::make('competence_check_field_mapping'),

                        Forms\Components\FileUpload::make('certificate_proof_template')
                            ->label(t('railsky.admin.authority_report_settings.fields.certificate_proof_template'))
                            ->disk('local')
                            ->directory('authority-templates')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240)
                            ->helperText(t('railsky.admin.authority_report_settings.fields.certificate_proof_template_help'))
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
                    ->label(t('railsky.admin.authority_report_settings.fields.authority_email'))
                    ->searchable()
                    ->copyable(),

                Tables\Columns\TextColumn::make('competence_check_interval_months')
                    ->label(t('railsky.admin.authority_report_settings.fields.check_interval'))
                    ->formatStateUsing(fn ($state) => $state.' '.__('railsky.labels.months'))
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('interval_description')
                    ->label(t('railsky.admin.authority_report_settings.fields.interval_description'))
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('retention_period_years')
                    ->label(t('railsky.admin.authority_report_settings.fields.retention'))
                    ->formatStateUsing(fn ($state) => $state.' '.__('railsky.labels.years'))
                    ->badge()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label(t('railsky.labels.last_modified'))
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\Action::make('configure_employment_mapping')
                    ->label(t('railsky.admin.authority_report_settings.actions.configure_employment_mapping'))
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('info')
                    ->visible(fn ($record) => ! empty($record->employment_declaration_template) && file_exists(storage_path('app/private/'.$record->employment_declaration_template)))
                    ->url(fn ($record) => route('filament.admin.resources.authority-report-settings.field-mapping', [
                        'record' => $record->id,
                        'type' => 'employment_declaration',
                    ])),
                Actions\Action::make('configure_competence_mapping')
                    ->label(t('railsky.admin.authority_report_settings.actions.configure_competence_mapping'))
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('info')
                    ->visible(fn ($record) => ! empty($record->competence_check_template) && file_exists(storage_path('app/private/'.$record->competence_check_template)))
                    ->url(fn ($record) => route('filament.admin.resources.authority-report-settings.field-mapping', [
                        'record' => $record->id,
                        'type' => 'competence_check',
                    ])),
                Actions\Action::make('configure_certificate_mapping')
                    ->label(t('railsky.admin.authority_report_settings.actions.configure_certificate_mapping'))
                    ->icon('heroicon-o-arrows-right-left')
                    ->color('info')
                    ->visible(fn ($record) => ! empty($record->certificate_proof_template) && file_exists(storage_path('app/private/'.$record->certificate_proof_template)))
                    ->url(fn ($record) => route('filament.admin.resources.authority-report-settings.field-mapping', [
                        'record' => $record->id,
                        'type' => 'certificate_proof',
                    ])),
            ])
            ->bulkActions([
                // No bulk actions for single-record resource
            ])
            ->emptyStateHeading(t('railsky.admin.authority_report_settings.empty_state.heading'))
            ->emptyStateDescription(t('railsky.admin.authority_report_settings.empty_state.description'))
            ->emptyStateActions([
                Actions\CreateAction::make()
                    ->label(t('railsky.admin.authority_report_settings.actions.create_settings')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAuthorityReportSettings::route('/'),
            'field-mapping' => Pages\FieldMapping::route('/{record}/field-mapping/{type}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }

    public static function canCreate(): bool
    {
        // Nur erlauben, wenn keine Settings existieren (global, ohne Tenant)
        return ! AuthorityReportSetting::exists();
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
