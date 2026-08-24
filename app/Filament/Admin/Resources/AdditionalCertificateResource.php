<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AdditionalCertificateResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\AdditionalCertificate;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AdditionalCertificateResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = AdditionalCertificate::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 10;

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
                Tabs::make(__('railsky.resources.additional_certificate.label'))
                    ->tabs([
                        Tabs\Tab::make(__('railsky.tabs.basic_data'))
                            ->schema([
                                Section::make(__('railsky.sections.employee_and_certificate'))
                                    ->schema([
                                        Forms\Components\Select::make('employee_id')
                                            ->label(t('railsky.labels.employee'))
                                            ->relationship('employee', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}"
                                            )
                                            ->searchable(['employee_number', 'first_name', 'last_name'])
                                            ->required(),
                                        Forms\Components\TextInput::make('certificate_number')
                                            ->label(t('railsky.labels.certificate_number'))
                                            ->maxLength(255),
                                        Forms\Components\DatePicker::make('issue_date')
                                            ->label(t('railsky.labels.issue_date'))
                                            ->required()
                                            ->default(now()),
                                        Forms\Components\DatePicker::make('expiry_date')
                                            ->label(t('railsky.labels.expiry_date')),
                                        Forms\Components\TextInput::make('issuing_authority')
                                            ->label(t('railsky.labels.issuing_authority'))
                                            ->maxLength(255),
                                        Forms\Components\Placeholder::make('status_display')
                                            ->label(t('railsky.fields.status'))
                                            ->content(fn ($record) => $record ? AdditionalCertificate::STATUSES[$record->status] ?? $record->status : __('railsky.options.status.in_progress'))
                                            ->helperText(t('railsky.help.status_change_via_actions')),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.class_authorization'))
                            ->schema([
                                Section::make(__('railsky.sections.vehicle_classes'))
                                    ->schema([
                                        Forms\Components\Toggle::make('has_class_a')
                                            ->label(t('railsky.labels.class_a'))
                                            ->default(false),
                                        Forms\Components\Select::make('class_b_type')
                                            ->label(t('railsky.labels.class_b_variant'))
                                            ->options(AdditionalCertificate::CLASS_B_TYPES)
                                            ->nullable()
                                            ->helperText(t('railsky.help.b_class_selection')),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.language_skills'))
                            ->schema([
                                Section::make(__('railsky.sections.languages'))
                                    ->schema([
                                        Forms\Components\CheckboxList::make('languageSkills')
                                            ->label(t('railsky.labels.language_skills'))
                                            ->relationship('languageSkills', 'language')
                                            ->searchable()
                                            ->bulkToggleable()
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->language}: {$record->level}"
                                            )
                                            ->helperText(t('railsky.help.select_language_skills')),
                                    ]),
                            ]),

                        Tabs\Tab::make(__('railsky.tabs.additional_information'))
                            ->schema([
                                Section::make(__('railsky.sections.further_information'))
                                    ->schema([
                                        Forms\Components\Textarea::make('additional_information')
                                            ->label(t('railsky.labels.additional_information'))
                                            ->rows(4)
                                            ->maxLength(65535),
                                        Forms\Components\Textarea::make('restrictions')
                                            ->label(t('railsky.labels.restrictions'))
                                            ->rows(4)
                                            ->maxLength(65535),
                                        Forms\Components\Textarea::make('notes')
                                            ->label(t('railsky.labels.internal_notes'))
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
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label(t('railsky.labels.employee_number'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(t('railsky.labels.employee'))
                    ->getStateUsing(fn ($record) => "{$record->employee->first_name} {$record->employee->last_name}"
                    )
                    ->searchable(['employee.first_name', 'employee.last_name']),
                Tables\Columns\TextColumn::make('certificate_number')
                    ->label(t('railsky.labels.certificate_number'))
                    ->searchable()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('classes_display')
                    ->label(t('railsky.labels.classes'))
                    ->getStateUsing(fn ($record) => $record->classes_display)
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('languageSkills')
                    ->label(t('railsky.labels.languages'))
                    ->getStateUsing(fn ($record) => $record->languageSkills->map(fn ($skill) => "{$skill->language}: {$skill->level}"
                    )->join(', ')
                    )
                    ->limit(50)
                    ->placeholder('-'),
                Tables\Columns\BadgeColumn::make('status')
                    ->label(t('railsky.fields.status'))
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
                    ->label(t('railsky.labels.valid_until'))
                    ->date()
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(t('railsky.fields.status'))
                    ->options(AdditionalCertificate::STATUSES),
                Tables\Filters\Filter::make('has_class_a')
                    ->label(t('railsky.labels.has_class_a'))
                    ->query(fn (Builder $query): Builder => $query->where('has_class_a', true)
                    ),
                Tables\Filters\SelectFilter::make('class_b_type')
                    ->label(t('railsky.labels.class_b_type'))
                    ->options(AdditionalCertificate::CLASS_B_TYPES),
                Tables\Filters\Filter::make('expiring_soon')
                    ->label(t('railsky.labels.expiring_soon'))
                    ->query(fn (Builder $query): Builder => $query->expiring()
                    ),
            ])
            ->recordActions([
                Actions\Action::make('generate_preview')
                    ->label(t('railsky.actions.preview'))
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->url(fn ($record) => route('additional-certificate.generate-preview', ['employee' => $record->employee_id]))
                    ->openUrlInNewTab(),

                Actions\Action::make('generate_certificate')
                    ->label(t('railsky.actions.issue'))
                    ->icon('heroicon-o-document-check')
                    ->color('success')
                    ->url(fn ($record) => route('additional-certificate.generate', ['employee' => $record->employee_id]))
                    ->openUrlInNewTab()
                    ->visible(fn ($record) => in_array($record->status, ['in_progress', null])),

                Actions\Action::make('suspend')
                    ->label(t('railsky.actions.suspend'))
                    ->icon('heroicon-o-pause')
                    ->color('warning')
                    ->form([
                        Forms\Components\Textarea::make('suspension_reason')
                            ->label(t('railsky.labels.suspension_reason'))
                            ->required()
                            ->rows(4)
                            ->helperText(t('railsky.help.suspension_reason')),
                    ])
                    ->action(function ($record, array $data) {
                        $timestamp = now()->format('Y-m-d H:i:s');
                        $reason = "[{$timestamp}] ".__('railsky.labels.suspended').': '.$data['suspension_reason'];

                        // Append to existing notes or create new
                        $existingNotes = $record->notes ? $record->notes."\n\n" : '';

                        $record->update([
                            'status' => 'suspended',
                            'notes' => $existingNotes.$reason,
                        ]);
                    })
                    ->visible(fn ($record) => $record->status === 'valid'),

                Actions\Action::make('revoke')
                    ->label(t('railsky.actions.revoke_certificate'))
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('revocation_reason')
                            ->label(t('railsky.labels.revocation_reason'))
                            ->required()
                            ->rows(4)
                            ->helperText(t('railsky.help.revocation_reason')),
                    ])
                    ->action(function ($record, array $data) {
                        $timestamp = now()->format('Y-m-d H:i:s');
                        $reason = "[{$timestamp}] ".__('railsky.labels.revoked').': '.$data['revocation_reason'];

                        // Append to existing notes or create new
                        $existingNotes = $record->notes ? $record->notes."\n\n" : '';

                        $record->update([
                            'status' => 'revoked',
                            'notes' => $existingNotes.$reason,
                        ]);
                    })
                    ->visible(fn ($record) => $record->status === 'valid'),

                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->visible(fn ($record) => ! in_array($record->status, ['valid'])),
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
