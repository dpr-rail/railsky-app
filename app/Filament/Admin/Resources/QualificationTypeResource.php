<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\QualificationTypeResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\EmployeeFunction;
use App\Models\QualificationType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QualificationTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = QualificationType::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 4;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.qualification_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.qualification_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.qualification_type.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.tabs.basic_data'))
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label(t('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Forms\Components\TextInput::make('name')
                            ->label(t('railsky.labels.name_english'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label(t('railsky.labels.name_german'))
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label(t('railsky.fields.description'))
                            ->rows(3),
                    ])->columns(2),

                Section::make(__('railsky.sections.categorization'))
                    ->schema([
                        Forms\Components\Select::make('category')
                            ->label(t('railsky.labels.category'))
                            ->options(QualificationType::CATEGORIES)
                            ->default('regular')
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state !== 'additional_certificate') {
                                    $set('additional_certificate_section', null);
                                }
                            }),
                        Forms\Components\Select::make('additional_certificate_section')
                            ->label(t('railsky.labels.additional_certificate_section'))
                            ->options(QualificationType::ADDITIONAL_CERTIFICATE_SECTIONS)
                            ->nullable()
                            ->visible(fn (callable $get) => $get('category') === 'additional_certificate')
                            ->helperText(t('railsky.help.certificate_section')),
                    ])->columns(2),

                Section::make(__('railsky.sections.validity_and_requirements'))
                    ->schema([
                        Forms\Components\TextInput::make('validity_months')
                            ->label(t('railsky.labels.validity_months'))
                            ->numeric()
                            ->helperText(t('railsky.help.renewal_months')),
                        Forms\Components\Toggle::make('requires_medical')
                            ->label(t('railsky.labels.requires_medical'))
                            ->default(false),
                        Forms\Components\Toggle::make('requires_exam')
                            ->label(t('railsky.labels.requires_exam'))
                            ->default(false),
                        Forms\Components\Toggle::make('is_active')
                            ->label(t('railsky.fields.active'))
                            ->default(true),
                    ])->columns(2),

                Section::make(__('railsky.sections.function_assignment'))
                    ->description(t('railsky.help.functions_requiring_qualification'))
                    ->schema([
                        Forms\Components\Select::make('required_for_functions')
                            ->label(t('railsky.labels.required_for_functions'))
                            ->multiple()
                            ->options(EmployeeFunction::pluck('name', 'id'))
                            ->searchable()
                            ->helperText(t('railsky.help.select_required_functions_qualification')),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(t('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('display_name')
                    ->label(t('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de']),
                Tables\Columns\BadgeColumn::make('category')
                    ->label(t('railsky.labels.category'))
                    ->colors([
                        'secondary' => 'regular',
                        'primary' => 'additional_certificate',
                    ])
                    ->formatStateUsing(fn ($state) => QualificationType::CATEGORIES[$state] ?? $state),
                Tables\Columns\TextColumn::make('additional_certificate_section')
                    ->label(t('railsky.labels.section'))
                    ->formatStateUsing(fn ($state) => $state ? QualificationType::ADDITIONAL_CERTIFICATE_SECTIONS[$state] : '-')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('validity_months')
                    ->label(t('railsky.labels.validity_months_short'))
                    ->numeric()
                    ->placeholder('-'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(t('railsky.fields.active'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('is_active')
                    ->label(t('railsky.fields.status'))
                    ->options([
                        '1' => __('railsky.options.status.active'),
                        '0' => __('railsky.options.status.inactive'),
                    ]),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                    Actions\RestoreBulkAction::make(),
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => Pages\ListQualificationTypes::route('/'),
            'create' => Pages\CreateQualificationType::route('/create'),
            'view' => Pages\ViewQualificationType::route('/{record}'),
            'edit' => Pages\EditQualificationType::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
