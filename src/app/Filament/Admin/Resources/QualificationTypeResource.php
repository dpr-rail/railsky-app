<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\QualificationTypeResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\QualificationType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QualificationTypeResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = QualificationType::class;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = null;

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
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Forms\Components\TextInput::make('name')
                            ->label(__('railsky.labels.name_english'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label(__('railsky.labels.name_german'))
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.fields.description'))
                            ->rows(3),
                    ])->columns(2),

                Section::make(__('railsky.sections.categorization'))
                    ->schema([
                        Forms\Components\Select::make('category')
                            ->label(__('railsky.labels.category'))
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
                            ->label(__('railsky.labels.additional_certificate_section'))
                            ->options(QualificationType::ADDITIONAL_CERTIFICATE_SECTIONS)
                            ->nullable()
                            ->visible(fn (callable $get) => $get('category') === 'additional_certificate')
                            ->helperText(__('railsky.help.certificate_section')),
                    ])->columns(2),

                Section::make(__('railsky.sections.validity_and_requirements'))
                    ->schema([
                        Forms\Components\TextInput::make('validity_months')
                            ->label(__('railsky.labels.validity_months'))
                            ->numeric()
                            ->helperText(__('railsky.help.renewal_months')),
                        Forms\Components\Toggle::make('requires_medical')
                            ->label(__('railsky.labels.requires_medical'))
                            ->default(false),
                        Forms\Components\Toggle::make('requires_exam')
                            ->label(__('railsky.labels.requires_exam'))
                            ->default(false),
                        Forms\Components\Toggle::make('is_active')
                            ->label(__('railsky.fields.active'))
                            ->default(true),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('display_name')
                    ->label(__('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de']),
                Tables\Columns\BadgeColumn::make('category')
                    ->label(__('railsky.labels.category'))
                    ->colors([
                        'secondary' => 'regular',
                        'primary' => 'additional_certificate',
                    ])
                    ->formatStateUsing(fn ($state) => QualificationType::CATEGORIES[$state] ?? $state),
                Tables\Columns\TextColumn::make('additional_certificate_section')
                    ->label(__('railsky.labels.section'))
                    ->formatStateUsing(fn ($state) => $state ? QualificationType::ADDITIONAL_CERTIFICATE_SECTIONS[$state] : '-')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('validity_months')
                    ->label(__('railsky.labels.validity_months_short'))
                    ->numeric()
                    ->placeholder('-'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.fields.active'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('is_active')
                    ->label(__('railsky.fields.status'))
                    ->options([
                        '1' => __('railsky.options.status.active'),
                        '0' => __('railsky.options.status.inactive'),
                    ]),
            ])
            ->actions([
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
