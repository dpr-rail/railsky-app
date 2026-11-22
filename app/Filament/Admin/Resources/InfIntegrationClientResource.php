<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfIntegrationClientResource\Pages;
use App\Models\InfIntegrationClient;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Tokens of external systems (e.g. track sensors) that report occupancy via the API.
 */
class InfIntegrationClientResource extends PricingResource
{
    protected static bool $shouldRegisterNavigation = true;

    protected static ?string $model = InfIntegrationClient::class;

    protected static string $i18n = 'integration_client';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-signal';

    protected static ?int $navigationSort = 66;

    public static function getLabel(): string
    {
        return parent::getLabel();
    }

    public static function getPluralLabel(): string
    {
        return parent::getPluralLabel();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(static::getLabel())->schema([
                Forms\Components\TextInput::make('name')->label(static::label('client_name'))->required()->maxLength(255),
                Forms\Components\CheckboxList::make('abilities')->label(static::label('abilities'))
                    ->options(static::optionList('ability', ['occupancy:write', 'occupancy:read']))->default(['occupancy:write']),
                Forms\Components\Toggle::make('is_active')->label(static::label('is_active'))->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(static::label('client_name'))->searchable(),
                Tables\Columns\TextColumn::make('token_prefix')->label(static::label('token'))->formatStateUsing(fn ($state) => $state.'…'),
                Tables\Columns\TextColumn::make('last_used_at')->label(static::label('last_used_at'))->dateTime()->placeholder('—'),
                Tables\Columns\IconColumn::make('is_active')->label(static::label('is_active'))->boolean(),
            ])
            ->recordActions([Actions\EditAction::make(), Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfIntegrationClients::route('/'),
            'create' => Pages\CreateInfIntegrationClient::route('/create'),
            'edit' => Pages\EditInfIntegrationClient::route('/{record}/edit'),
        ];
    }
}
