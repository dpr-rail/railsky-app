<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\OperatingUnitResource\Pages;
use App\Models\OperatingUnit;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;

class OperatingUnitResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = OperatingUnit::class;
    protected static ?string $requiredModule = null;
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-building-office";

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
                Section::make('Betriebsstelle Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->maxLength(10)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Textarea::make('description')
                            ->label('Beschreibung')
                            ->rows(3),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktiv')
                            ->default(true),
                    ])->columns(2),

                Section::make('Adresse')
                    ->schema([
                        Forms\Components\TextInput::make('street')
                            ->label('Straße'),
                        Forms\Components\TextInput::make('city')
                            ->label('Stadt'),
                        Forms\Components\TextInput::make('postal_code')
                            ->label('PLZ'),
                        Forms\Components\TextInput::make('country')
                            ->label('Land')
                            ->default('Germany'),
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
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('city')
                    ->label('Stadt')
                    ->searchable(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('Aktiv'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt am')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        '1' => 'Aktiv',
                        '0' => 'Inaktiv',
                    ])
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
        return parent::getEloquentQuery()
            ->where('tenant_id', auth()->user()?->tenant_id)
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}