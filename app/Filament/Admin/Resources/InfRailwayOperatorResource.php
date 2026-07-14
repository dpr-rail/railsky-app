<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfRailwayOperatorResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfRailwayOperator;
use App\Services\TrassenFlixSyncService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfRailwayOperatorResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $model = InfRailwayOperator::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 40;

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.resources.railway_operator.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.resources.railway_operator.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.resources.railway_operator.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.group');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('railsky.infrastructure.railway_operator.sections.contact'))->schema([
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('name')
                        ->label(__('railsky.labels.name'))
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('short_code')
                        ->label(__('railsky.infrastructure.railway_operator.fields.short_code'))
                        ->maxLength(20),
                ]),
                Grid::make(3)->schema([
                    Forms\Components\TextInput::make('contact_person')
                        ->label(__('railsky.labels.contact_person'))
                        ->maxLength(255),
                    Forms\Components\TextInput::make('email')
                        ->label(__('railsky.labels.email'))
                        ->email()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('phone')
                        ->label(__('railsky.labels.phone'))
                        ->tel()
                        ->maxLength(50),
                ]),
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('license_number')
                        ->label(__('railsky.infrastructure.railway_operator.fields.license_number'))
                        ->maxLength(100),
                    Forms\Components\Toggle::make('is_active')
                        ->label(__('railsky.labels.active'))
                        ->default(true),
                ]),
                Forms\Components\Textarea::make('address')
                    ->label(__('railsky.labels.address'))
                    ->rows(2)
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('notes')
                    ->label(__('railsky.labels.notes'))
                    ->rows(2)
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('short_code')->label(__('railsky.infrastructure.railway_operator.labels.short_code_column'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->label(__('railsky.labels.name'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('contact_person')->label(__('railsky.infrastructure.railway_operator.labels.contact_short'))->searchable(),
                Tables\Columns\TextColumn::make('email')->label(__('railsky.labels.email'))->searchable(),
                Tables\Columns\IconColumn::make('is_active')->label(__('railsky.labels.active'))->boolean(),
                Tables\Columns\IconColumn::make('trassenflix_company_id')
                    ->label(__('railsky.infrastructure.railway_operator.labels.trassenflix_sync_short'))
                    ->state(fn ($record) => (bool) $record->trassenflix_company_id)
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn ($record) => $record->trassenflix_company_id
                        ? __('railsky.infrastructure.railway_operator.labels.trassenflix_id', ['id' => $record->trassenflix_company_id])
                        : __('railsky.infrastructure.railway_operator.messages.not_yet_synced')),
            ])
            ->defaultSort('name')
            ->recordActions([
                Actions\Action::make('sync_to_trassenflix')
                    ->label(__('railsky.infrastructure.railway_operator.actions.send_to_trassenflix'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('warning')
                    ->action(function (InfRailwayOperator $record) {
                        try {
                            app(TrassenFlixSyncService::class)->syncRailwayOperator($record, current_tenant());
                            $record->refresh();
                            Notification::make()->success()
                                ->title(__('railsky.infrastructure.railway_operator.messages.synced'))
                                ->body(__('railsky.infrastructure.railway_operator.labels.trassenflix_id', ['id' => $record->trassenflix_company_id ?? '–']))
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()->danger()->title(__('railsky.infrastructure.railway_operator.messages.sync_error'))->body($e->getMessage())->send();
                        }
                    }),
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
            'index' => Pages\ListInfRailwayOperators::route('/'),
            'create' => Pages\CreateInfRailwayOperator::route('/create'),
            'edit' => Pages\EditInfRailwayOperator::route('/{record}/edit'),
        ];
    }
}
