<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\OperatingUnitResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\OperatingUnit;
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

class OperatingUnitResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = OperatingUnit::class;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.operating_unit.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.operating_unit.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.operating_unit.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.administration');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.operating_unit_details'))
                    ->schema([
                        Forms\Components\Select::make('type')
                            ->label(__('railsky.labels.type'))
                            ->required()
                            ->options(function () {
                                $tenant = tenancy()->tenant;
                                $quotaService = app(\App\Services\OperatingUnitQuotaService::class);

                                $options = [];

                                // Check Personnel Module
                                $evuQuota = $quotaService->canCreateOperatingUnit($tenant, 'personal_management');
                                if ($evuQuota['allowed']) {
                                    $options['evu'] = __('railsky.options.operating_unit_type.evu_with_quota', ['current' => $evuQuota['current'], 'max' => $evuQuota['max']]);
                                }

                                // Check Infrastructure Module
                                $eiuQuota = $quotaService->canCreateOperatingUnit($tenant, 'infrastructure_management');
                                if ($eiuQuota['allowed']) {
                                    $options['eiu'] = __('railsky.options.operating_unit_type.eiu_with_quota', ['current' => $eiuQuota['current'], 'max' => $eiuQuota['max']]);
                                }

                                return $options;
                            })
                            ->helperText(function () {
                                $tenant = tenancy()->tenant;
                                $quotaService = app(\App\Services\OperatingUnitQuotaService::class);

                                $messages = [];

                                $evuQuota = $quotaService->canCreateOperatingUnit($tenant, 'personal_management');
                                if (! $evuQuota['allowed']) {
                                    $messages[] = "EVU: {$evuQuota['message']}";
                                }

                                $eiuQuota = $quotaService->canCreateOperatingUnit($tenant, 'infrastructure_management');
                                if (! $eiuQuota['allowed']) {
                                    $messages[] = "EIU: {$eiuQuota['message']}";
                                }

                                return ! empty($messages)
                                    ? implode(' | ', $messages)
                                    : __('railsky.help.select_type_based_on_module');
                            })
                            ->disabled(fn ($record) => $record !== null), // Disable on edit
                        Forms\Components\TextInput::make('name')
                            ->label(__('railsky.labels.name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->maxLength(10)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.labels.description'))
                            ->rows(3),
                        Forms\Components\Toggle::make('is_primary')
                            ->label(__('railsky.labels.primary_operating_unit'))
                            ->helperText(__('railsky.help.first_operating_unit_per_module'))
                            ->default(false)
                            ->disabled(), // Cannot be manually set
                        Forms\Components\Select::make('status')
                            ->label(__('railsky.labels.status'))
                            ->options([
                                'active' => __('railsky.options.status.active'),
                                'inactive' => __('railsky.options.status.inactive'),
                            ])
                            ->default('active'),
                    ])->columns(2),

                Section::make(__('railsky.sections.address'))
                    ->schema([
                        Forms\Components\TextInput::make('street')
                            ->label(__('railsky.labels.street')),
                        Forms\Components\TextInput::make('city')
                            ->label(__('railsky.labels.city')),
                        Forms\Components\TextInput::make('postal_code')
                            ->label(__('railsky.labels.postal_code')),
                        Forms\Components\TextInput::make('country')
                            ->label(__('railsky.labels.country'))
                            ->default('Germany'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('type')
                    ->label(__('railsky.labels.type'))
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'evu' => 'EVU',
                        'eiu' => 'EIU',
                        default => $state,
                    })
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'evu' => 'info',
                        'eiu' => 'warning',
                        default => 'gray',
                    })
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.labels.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_primary')
                    ->label(__('railsky.labels.primary'))
                    ->boolean()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('railsky.labels.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'inactive' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.labels.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('is_active')
                    ->label(__('railsky.labels.status'))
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
            'index' => Pages\ListOperatingUnits::route('/'),
            'create' => Pages\CreateOperatingUnit::route('/create'),
            'view' => Pages\ViewOperatingUnit::route('/{record}'),
            'edit' => Pages\EditOperatingUnit::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        // In multi-database tenancy, no tenant_id filter needed
        // Data is already isolated in separate tenant database
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                \Illuminate\Database\Eloquent\SoftDeletingScope::class,
            ]);
    }
}
