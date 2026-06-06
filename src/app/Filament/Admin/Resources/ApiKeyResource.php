<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ApiKeyResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\ApiKey;
use App\Models\BillableItem;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ApiKeyResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = ApiKey::class;

    protected static ?int $navigationSort = 90;

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-key';
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.api_key.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation_groups.system');
    }

    public static function getModelLabel(): string
    {
        return __('railsky.resources.api_key.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('railsky.resources.api_key.plural_label');
    }

    /**
     * API Keys require api_access feature
     * (checked dynamically via Permission Matrix in HasSubscriptionAccess trait)
     */
    protected static ?string $requiredModule = null; // Set dynamically via Permission Matrix

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false; // Set dynamically via Permission Matrix

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.sections.api_key_details'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label(__('railsky.labels.api_key_name'))
                            ->helperText(__('railsky.help.api_key_name')),

                        Forms\Components\Select::make('allowed_modules')
                            ->multiple()
                            ->options(function () {
                                // Get modules the tenant is subscribed to
                                $tenant = tenant();
                                if (! $tenant) {
                                    return [];
                                }

                                $activeModules = \App\Models\SubscriptionItem::where('tenant_id', $tenant->id)
                                    ->where('item_type', BillableItem::TYPE_MODULE)
                                    ->where('status', \App\Models\SubscriptionItem::STATUS_ACTIVE)
                                    ->where('subscription_end', '>', now())
                                    ->get()
                                    ->pluck('item_name', 'item_code')
                                    ->toArray();

                                if (empty($activeModules)) {
                                    return ['*' => __('railsky.options.all_modules_none_active')];
                                }

                                return array_merge(['*' => __('railsky.options.all_active_modules')], $activeModules);
                            })
                            ->required()
                            ->label(__('railsky.labels.allowed_modules'))
                            ->helperText(__('railsky.help.allowed_modules'))
                            ->reactive()
                            ->afterStateUpdated(function ($state, Set $set) {
                                // If "All Modules" is selected, clear other selections
                                if (is_array($state) && in_array('*', $state)) {
                                    $set('allowed_modules', ['*']);
                                }
                            }),

                        Forms\Components\CheckboxList::make('permissions')
                            ->options([
                                'read' => __('railsky.options.permission.read'),
                                'write' => __('railsky.options.permission.write'),
                                'delete' => __('railsky.options.permission.delete'),
                            ])
                            ->default(['read', 'write'])
                            ->required()
                            ->label(__('railsky.labels.api_permissions'))
                            ->helperText(__('railsky.help.api_permissions'))
                            ->columns(3),
                    ]),

                Section::make(__('railsky.sections.security_restrictions'))
                    ->schema([
                        Forms\Components\TagsInput::make('ip_whitelist')
                            ->label(__('railsky.labels.ip_whitelist'))
                            ->helperText(__('railsky.help.ip_whitelist'))
                            ->placeholder('192.168.1.100, 10.0.0.0/8')
                            ->splitKeys(['Enter', ',', ' ']),

                        Forms\Components\TextInput::make('rate_limit')
                            ->numeric()
                            ->default(1000)
                            ->required()
                            ->label(__('railsky.labels.rate_limit'))
                            ->helperText(__('railsky.help.rate_limit'))
                            ->minValue(1)
                            ->maxValue(10000),

                        Forms\Components\DateTimePicker::make('expires_at')
                            ->label(__('railsky.labels.expiration_date'))
                            ->helperText(__('railsky.help.expiration_date'))
                            ->nullable()
                            ->minDate(now()->addDay())
                            ->native(false),
                    ]),

                Section::make(__('railsky.sections.notes'))
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label(__('railsky.labels.internal_notes'))
                            ->helperText(__('railsky.help.internal_notes'))
                            ->rows(3)
                            ->maxLength(1000),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('key_prefix')
                    ->label(__('railsky.labels.api_key'))
                    ->formatStateUsing(fn (string $state): string => $state.str_repeat('*', 36))
                    ->copyable()
                    ->copyMessage(__('railsky.messages.key_prefix_copied'))
                    ->copyMessageDuration(1500)
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label(__('railsky.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->description(fn (ApiKey $record): string => count($record->allowed_modules ?? []).' '.__('railsky.labels.modules')
                    ),

                Tables\Columns\BadgeColumn::make('allowed_modules')
                    ->label(__('railsky.labels.modules'))
                    ->formatStateUsing(function ($state) {
                        $modules = is_array($state) ? $state : [];
                        if (in_array('*', $modules)) {
                            return __('railsky.options.all_modules');
                        }

                        return count($modules).' '.__('railsky.labels.modules');
                    })
                    ->colors([
                        'success' => fn ($state): bool => in_array('*', is_array($state) ? $state : []),
                        'primary' => fn ($state): bool => ! in_array('*', is_array($state) ? $state : []),
                    ]),

                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.fields.status'))
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->sortable(),

                Tables\Columns\TextColumn::make('last_used_at')
                    ->label(__('railsky.labels.last_used'))
                    ->dateTime()
                    ->since()
                    ->sortable()
                    ->toggleable()
                    ->placeholder(__('railsky.labels.never_used')),

                Tables\Columns\TextColumn::make('expires_at')
                    ->label(__('railsky.labels.expires'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable()
                    ->placeholder(__('railsky.labels.never'))
                    ->description(fn (ApiKey $record): ?string => $record->isExpiringSoon() ? '⚠️ '.__('railsky.labels.expiring_soon') : null
                    )
                    ->color(fn (ApiKey $record): string => $record->isExpiringSoon() ? 'warning' : 'gray'
                    ),

                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('railsky.labels.active_status'))
                    ->placeholder(__('railsky.labels.all_keys'))
                    ->trueLabel(__('railsky.labels.active_only'))
                    ->falseLabel(__('railsky.labels.inactive_only')),

                Tables\Filters\Filter::make('expiring_soon')
                    ->label(__('railsky.labels.expiring_soon_30_days'))
                    ->query(fn (Builder $query): Builder => $query->whereNotNull('expires_at')
                        ->where('expires_at', '>', now())
                        ->where('expires_at', '<=', now()->addDays(30))
                    ),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->label(__('railsky.actions.revoke'))
                    ->modalHeading(__('railsky.modals.revoke_api_key'))
                    ->modalDescription(__('railsky.modals.revoke_api_key_description'))
                    ->successNotificationTitle(__('railsky.messages.api_key_revoked')),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make()
                        ->label(__('railsky.actions.revoke_selected'))
                        ->modalHeading(__('railsky.modals.revoke_api_keys'))
                        ->modalDescription(__('railsky.modals.revoke_api_keys_description')),
                    Actions\ForceDeleteBulkAction::make(),
                    Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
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
            'index' => Pages\ListApiKeys::route('/'),
            'create' => Pages\CreateApiKey::route('/create'),
            'view' => Pages\ViewApiKey::route('/{record}'),
            'edit' => Pages\EditApiKey::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);

        // Filter by current tenant
        if (tenant()) {
            $query->where('tenant_id', tenant()->id);
        }

        return $query;
    }

    public static function canViewAny(): bool
    {
        // Use Permission Matrix check from trait
        return parent::canViewAny();
    }
}
