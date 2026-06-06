<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EventStatusResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\EventStatus;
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

class EventStatusResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = EventStatus::class;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-check-circle';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.event_status.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.event_status.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.event_status.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Ereignisstatus Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Textarea::make('description')
                            ->label('Beschreibung')
                            ->rows(3),
                        Forms\Components\ColorPicker::make('color')
                            ->label('Farbe')
                            ->hex(),
                        Forms\Components\Toggle::make('is_final')
                            ->label('Endstatus'),
                        Forms\Components\Toggle::make('requires_action')
                            ->label('Aktion erforderlich'),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktiv')
                            ->default(true),
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Sortierreihenfolge')
                            ->numeric()
                            ->default(0),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('code')
                    ->label('Code')
                    ->searchable(),
                Tables\Columns\ColorColumn::make('color')
                    ->label('Farbe'),
                Tables\Columns\IconColumn::make('is_final')
                    ->label('Endstatus')
                    ->boolean(),
                Tables\Columns\IconColumn::make('requires_action')
                    ->label('Aktion erforderlich')
                    ->boolean(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('Aktiv'),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Reihenfolge')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt am')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        '1' => 'Aktiv',
                        '0' => 'Inaktiv',
                    ]),
                Tables\Filters\TernaryFilter::make('is_final')
                    ->label('Endstatus'),
                Tables\Filters\TernaryFilter::make('requires_action')
                    ->label('Aktion erforderlich'),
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
            ])
            ->defaultSort('sort_order');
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
            'index' => Pages\ListEventStatuses::route('/'),
            'create' => Pages\CreateEventStatus::route('/create'),
            'view' => Pages\ViewEventStatus::route('/{record}'),
            'edit' => Pages\EditEventStatus::route('/{record}/edit'),
        ];
    }

    // Removed getEloquentQuery - not needed as each tenant has their own database
}
