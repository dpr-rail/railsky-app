<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EventTypeResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\EventType;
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

class EventTypeResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = EventType::class;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.event_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.event_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.event_type.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Ereignistyp Details')
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('category')
                            ->label('Kategorie')
                            ->options([
                                'A' => 'A - Unfälle',
                                'B' => 'B - Betriebsstörungen',
                                'C' => 'C - Systemleistung',
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('broader')
                            ->label('Übergeordnet')
                            ->maxLength(50)
                            ->helperText(__('railsky.help.parent_code_hierarchy')),

                        Forms\Components\TextInput::make('name')
                            ->label('Name (Englisch)')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('name_de')
                            ->label('Name (Deutsch)')
                            ->maxLength(255),

                        Forms\Components\Textarea::make('description')
                            ->label('Beschreibung (Englisch)')
                            ->rows(3),

                        Forms\Components\Textarea::make('description_de')
                            ->label('Beschreibung (Deutsch)')
                            ->rows(3),

                        Forms\Components\ColorPicker::make('color')
                            ->label('Farbe')
                            ->hex()
                            ->default('#6B7280'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktiv')
                            ->default(true),

                        Forms\Components\Toggle::make('requires_immediate_notification')
                            ->label('Sofortige Benachrichtigung erforderlich'),

                        Forms\Components\Select::make('default_severity_level_id')
                            ->label('Standard Schweregrad')
                            ->relationship('defaultSeverityLevel', 'name')
                            ->searchable()
                            ->preload(),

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
                Tables\Columns\TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('category')
                    ->label('Kategorie')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'A' => 'danger',
                        'B' => 'warning',
                        'C' => 'primary',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'A' => 'A - Unfälle',
                        'B' => 'B - Betriebsstörungen',
                        'C' => 'C - Systemleistung',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('name')
                    ->label('Name (EN)')
                    ->searchable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('name_de')
                    ->label('Name (DE)')
                    ->searchable()
                    ->limit(50),

                Tables\Columns\TextColumn::make('broader')
                    ->label('Übergeordnet')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\ColorColumn::make('color')
                    ->label('Farbe'),

                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('Aktiv'),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Reihenfolge')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt am')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),

                Tables\Filters\SelectFilter::make('category')
                    ->label('Kategorie')
                    ->options([
                        'A' => 'A - Unfälle',
                        'B' => 'B - Betriebsstörungen',
                        'C' => 'C - Systemleistung',
                    ]),

                Tables\Filters\SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        '1' => 'Aktiv',
                        '0' => 'Inaktiv',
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
            'index' => Pages\ListEventTypes::route('/'),
            'create' => Pages\CreateEventType::route('/create'),
            'view' => Pages\ViewEventType::route('/{record}'),
            'edit' => Pages\EditEventType::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }
}
