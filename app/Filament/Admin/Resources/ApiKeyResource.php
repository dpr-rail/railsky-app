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
use Illuminate\Support\Facades\Auth;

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
        return 'API Keys';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'System';
    }

    public static function getModelLabel(): string
    {
        return 'API Key';
    }

    public static function getPluralModelLabel(): string
    {
        return 'API Keys';
    }

    /**
     * API Keys require api_access feature
     * (checked dynamically via Permission Matrix in HasSubscriptionAccess trait)
     */
    protected static ?string $requiredModule = null; // Set dynamically via Permission Matrix
    protected static ?string $requiredFeature = null; // Set dynamically via Permission Matrix

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('API Key Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('API Key Name')
                            ->helperText('A descriptive name to identify this API key (e.g., "HR System Integration")'),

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
                                    return ['*' => 'All Modules (None currently active)'];
                                }

                                return array_merge(['*' => 'All Active Modules'], $activeModules);
                            })
                            ->required()
                            ->label('Allowed Modules')
                            ->helperText('Select which modules this API key can access. Only active subscriptions are shown.')
                            ->reactive()
                            ->afterStateUpdated(function ($state, Set $set) {
                                // If "All Modules" is selected, clear other selections
                                if (is_array($state) && in_array('*', $state)) {
                                    $set('allowed_modules', ['*']);
                                }
                            }),

                        Forms\Components\CheckboxList::make('permissions')
                            ->options([
                                'read' => 'Read (GET)',
                                'write' => 'Write (POST, PUT)',
                                'delete' => 'Delete (DELETE)',
                            ])
                            ->default(['read', 'write'])
                            ->required()
                            ->label('API Permissions')
                            ->helperText('Select which HTTP methods this API key can use')
                            ->columns(3),
                    ]),

                Section::make('Security & Restrictions')
                    ->schema([
                        Forms\Components\TagsInput::make('ip_whitelist')
                            ->label('IP Whitelist')
                            ->helperText('Optional: Restrict API key to specific IP addresses or CIDR ranges (e.g., 192.168.1.0/24)')
                            ->placeholder('192.168.1.100, 10.0.0.0/8')
                            ->splitKeys(['Enter', ',', ' ']),

                        Forms\Components\TextInput::make('rate_limit')
                            ->numeric()
                            ->default(1000)
                            ->required()
                            ->label('Rate Limit (requests per hour)')
                            ->helperText('Maximum number of API requests allowed per hour (default: 1000)')
                            ->minValue(1)
                            ->maxValue(10000),

                        Forms\Components\DateTimePicker::make('expires_at')
                            ->label('Expiration Date')
                            ->helperText('Optional: Set when this API key should automatically expire')
                            ->nullable()
                            ->minDate(now()->addDay())
                            ->native(false),
                    ]),

                Section::make('Notes')
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Internal Notes')
                            ->helperText('Optional notes for internal reference (not visible via API)')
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
                    ->label('API Key')
                    ->formatStateUsing(fn (string $state): string => $state . str_repeat('*', 36))
                    ->copyable()
                    ->copyMessage('Key prefix copied')
                    ->copyMessageDuration(1500)
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable()
                    ->description(fn (ApiKey $record): string =>
                        count($record->allowed_modules ?? []) . ' module(s)'
                    ),

                Tables\Columns\BadgeColumn::make('allowed_modules')
                    ->label('Modules')
                    ->formatStateUsing(function ($state) {
                        $modules = is_array($state) ? $state : [];
                        if (in_array('*', $modules)) {
                            return 'All Modules';
                        }
                        return count($modules) . ' modules';
                    })
                    ->colors([
                        'success' => fn ($state): bool => in_array('*', is_array($state) ? $state : []),
                        'primary' => fn ($state): bool => !in_array('*', is_array($state) ? $state : []),
                    ]),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Status')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('danger')
                    ->sortable(),

                Tables\Columns\TextColumn::make('last_used_at')
                    ->label('Last Used')
                    ->dateTime()
                    ->since()
                    ->sortable()
                    ->toggleable()
                    ->placeholder('Never used'),

                Tables\Columns\TextColumn::make('expires_at')
                    ->label('Expires')
                    ->dateTime()
                    ->sortable()
                    ->toggleable()
                    ->placeholder('Never')
                    ->description(fn (ApiKey $record): ?string =>
                        $record->isExpiringSoon() ? '⚠️ Expiring soon' : null
                    )
                    ->color(fn (ApiKey $record): string =>
                        $record->isExpiringSoon() ? 'warning' : 'gray'
                    ),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active Status')
                    ->placeholder('All keys')
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only'),

                Tables\Filters\Filter::make('expiring_soon')
                    ->label('Expiring Soon (30 days)')
                    ->query(fn (Builder $query): Builder =>
                        $query->whereNotNull('expires_at')
                            ->where('expires_at', '>', now())
                            ->where('expires_at', '<=', now()->addDays(30))
                    ),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->label('Revoke')
                    ->modalHeading('Revoke API Key')
                    ->modalDescription('Are you sure you want to revoke this API key? This action will immediately deactivate the key.')
                    ->successNotificationTitle('API Key revoked'),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make()
                        ->label('Revoke Selected')
                        ->modalHeading('Revoke API Keys')
                        ->modalDescription('Are you sure you want to revoke the selected API keys?'),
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
