<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfZuglaufmeldungTypeResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfZuglaufmeldungType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfZuglaufmeldungTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $model = InfZuglaufmeldungType::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?int $navigationSort = 50;

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.resources.zuglaufmeldung_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.resources.zuglaufmeldung_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.resources.zuglaufmeldung_type.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.settings');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('railsky.infrastructure.zuglaufmeldung_type.sections.code'))->schema([
                Grid::make(3)->schema([
                    Forms\Components\TextInput::make('code')
                        ->label(__('railsky.labels.code'))
                        ->required()
                        ->maxLength(50)
                        ->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('zmb_code')
                        ->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.zmb_code'))
                        ->maxLength(10)
                        ->nullable()
                        ->placeholder('z.B. Fe, Ak, Ve')
                        ->helperText(t('railsky.infrastructure.zuglaufmeldung_type.help.zmb_code')),
                    Forms\Components\TextInput::make('sort_order')
                        ->label(__('railsky.labels.sort_order'))
                        ->numeric()
                        ->default(0),
                ]),
                Forms\Components\TextInput::make('label')
                    ->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.designation'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]),
            Section::make(__('railsky.infrastructure.zuglaufmeldung_type.sections.auto_assignment'))->schema([
                Forms\Components\Toggle::make('use_for_regular')
                    ->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.regular_case')),
                Forms\Components\Toggle::make('use_for_crossing')
                    ->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.crossing')),
                Forms\Components\Toggle::make('use_for_overtaking')
                    ->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.overtaking')),
                Forms\Components\Toggle::make('is_active')
                    ->label(__('railsky.labels.active'))
                    ->default(true),
            ]),
            Section::make(__('railsky.infrastructure.zuglaufmeldung_type.sections.zlb_behavior'))->schema([
                Forms\Components\Toggle::make('is_station_release')
                    ->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.release_section'))
                    ->helperText(t('railsky.infrastructure.zuglaufmeldung_type.help.release_section'))
                    ->default(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label(__('railsky.labels.code'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('zmb_code')->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.zmb_code_short'))->placeholder('—'),
                Tables\Columns\TextColumn::make('label')->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.designation'))->searchable(),
                Tables\Columns\IconColumn::make('use_for_regular')->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.regular_short'))->boolean(),
                Tables\Columns\IconColumn::make('use_for_crossing')->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.crossing_short'))->boolean(),
                Tables\Columns\IconColumn::make('use_for_overtaking')->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.overtaking_short'))->boolean(),
                Tables\Columns\TextColumn::make('sort_order')->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.sort_order_short'))->sortable(),
                Tables\Columns\IconColumn::make('is_active')->label(__('railsky.labels.active'))->boolean(),
                Tables\Columns\IconColumn::make('is_station_release')->label(__('railsky.infrastructure.zuglaufmeldung_type.labels.release_short'))->boolean(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfZuglaufmeldungTypes::route('/'),
            'create' => Pages\CreateInfZuglaufmeldungType::route('/create'),
            'edit' => Pages\EditInfZuglaufmeldungType::route('/{record}/edit'),
        ];
    }
}
