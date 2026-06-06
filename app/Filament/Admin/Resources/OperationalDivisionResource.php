<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\OperationalDivisionResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\OperationalDivision;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class OperationalDivisionResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = OperationalDivision::class;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        return false;
    }

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.operational_division.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.operational_division.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.operational_division.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.operational_division_details'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(__('railsky.labels.name'))
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),

                        Forms\Components\Select::make('type')
                            ->label(__('railsky.labels.type'))
                            ->options([
                                'eiu' => __('railsky.options.division_type.eiu'),
                                'evu' => __('railsky.options.division_type.evu'),
                            ])
                            ->required(),

                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.labels.description'))
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),

                Section::make(__('railsky.sections.address'))
                    ->schema([
                        Forms\Components\TextInput::make('street')
                            ->label(__('railsky.labels.street'))
                            ->maxLength(255),

                        Forms\Components\TextInput::make('house_number')
                            ->label(__('railsky.labels.house_number'))
                            ->maxLength(20),

                        Forms\Components\TextInput::make('postal_code')
                            ->label(__('railsky.labels.postal_code'))
                            ->maxLength(20),

                        Forms\Components\TextInput::make('city')
                            ->label(__('railsky.labels.city'))
                            ->maxLength(255),

                        Forms\Components\TextInput::make('country')
                            ->label(__('railsky.labels.country'))
                            ->default('Deutschland')
                            ->maxLength(255),
                    ])->columns(3),

                Section::make(__('railsky.sections.contact'))
                    ->schema([
                        Forms\Components\TextInput::make('contact_email')
                            ->label(__('railsky.labels.contact_email'))
                            ->email()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('contact_phone')
                            ->label(__('railsky.labels.contact_phone'))
                            ->tel()
                            ->maxLength(50),
                    ])->columns(2),

                Section::make(__('railsky.sections.status_settings'))
                    ->schema([
                        Forms\Components\Toggle::make('is_primary')
                            ->label(__('railsky.labels.is_primary'))
                            ->helperText(__('railsky.help.primary_division_only')),

                        Forms\Components\Select::make('status')
                            ->label(__('railsky.labels.status'))
                            ->options([
                                'active' => __('railsky.options.status.active'),
                                'inactive' => __('railsky.options.status.inactive'),
                                'suspended' => __('railsky.options.status.suspended'),
                            ])
                            ->default('active')
                            ->required(),
                    ])->columns(2),

                Section::make(__('railsky.sections.settings'))
                    ->description(__('railsky.sections.additional_configurations'))
                    ->schema([
                        Forms\Components\KeyValue::make('settings')
                            ->label(__('railsky.labels.settings'))
                            ->helperText(__('railsky.help.key_value_settings')),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.labels.name'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('type')
                    ->label(__('railsky.labels.type'))
                    ->colors([
                        'primary' => 'eiu',
                        'success' => 'evu',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'eiu' => 'EIU',
                        'evu' => 'EVU',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('deployment_locations_count')
                    ->label(__('railsky.labels.deployment_locations'))
                    ->counts('deploymentLocations')
                    ->sortable(),

                Tables\Columns\TextColumn::make('employees_count')
                    ->label(__('railsky.labels.employees'))
                    ->counts('employees')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_primary')
                    ->label(__('railsky.labels.primary'))
                    ->boolean(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label(__('railsky.labels.status'))
                    ->colors([
                        'success' => 'active',
                        'warning' => 'inactive',
                        'danger' => 'suspended',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => __('railsky.options.status.active'),
                        'inactive' => __('railsky.options.status.inactive'),
                        'suspended' => __('railsky.options.status.suspended'),
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.labels.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label(__('railsky.labels.type'))
                    ->options([
                        'eiu' => __('railsky.options.division_type.eiu_short'),
                        'evu' => __('railsky.options.division_type.evu_short'),
                    ]),

                Tables\Filters\SelectFilter::make('status')
                    ->label(__('railsky.labels.status'))
                    ->options([
                        'active' => __('railsky.options.status.active'),
                        'inactive' => __('railsky.options.status.inactive'),
                        'suspended' => __('railsky.options.status.suspended'),
                    ]),

                Tables\Filters\SelectFilter::make('is_primary')
                    ->label(__('railsky.labels.primary_division'))
                    ->options([
                        '1' => __('railsky.options.boolean.yes'),
                        '0' => __('railsky.options.boolean.no'),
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
            'index' => Pages\ListOperationalDivisions::route('/'),
            'create' => Pages\CreateOperationalDivision::route('/create'),
            'view' => Pages\ViewOperationalDivision::route('/{record}'),
            'edit' => Pages\EditOperationalDivision::route('/{record}/edit'),
        ];
    }
}
