<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EventFactorResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\EventFactor;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class EventFactorResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = EventFactor::class;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.event_factor.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.event_factor.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.event_factor.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Ereignisfaktor Details')
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),

                        Forms\Components\Select::make('type')
                            ->label('Typ')
                            ->options([
                                'contributing' => 'Beitragend (Contributing)',
                                'systemic' => 'Systemisch (Systemic)',
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('broader')
                            ->label('Übergeordnet')
                            ->maxLength(50)
                            ->helperText(__('railsky.help.parent_code_hierarchy')),

                        Forms\Components\TextInput::make('top_concept_of')
                            ->label('Top-Konzept von')
                            ->maxLength(50),

                        Forms\Components\TextInput::make('name')
                            ->label('Name (Englisch)')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('name_de')
                            ->label('Name (Deutsch)')
                            ->maxLength(255),

                        Forms\Components\Textarea::make('definition')
                            ->label('Definition (Englisch)')
                            ->rows(4),

                        Forms\Components\Textarea::make('definition_de')
                            ->label('Definition (Deutsch)')
                            ->rows(4),

                        Forms\Components\ColorPicker::make('color')
                            ->label('Farbe')
                            ->hex()
                            ->default('#6B7280'),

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
                Tables\Columns\TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('Typ')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'contributing' => 'success',
                        'systemic' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'contributing' => 'Beitragend',
                        'systemic' => 'Systemisch',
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

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt am')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),

                Tables\Filters\SelectFilter::make('type')
                    ->label('Typ')
                    ->options([
                        'contributing' => 'Beitragend',
                        'systemic' => 'Systemisch',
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
                    Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('type', 'asc');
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
            'index' => Pages\ListEventFactors::route('/'),
            'create' => Pages\CreateEventFactor::route('/create'),
            'view' => Pages\ViewEventFactor::route('/{record}'),
            'edit' => Pages\EditEventFactor::route('/{record}/edit'),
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
