<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfRailwayOperatorResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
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
    use HasSubscriptionAccess;

    protected static ?string $model = InfRailwayOperator::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?int $navigationSort = 40;

    public static function getNavigationLabel(): string
    {
        return 'EVU-Kunden';
    }

    public static function getLabel(): string
    {
        return 'EVU-Kunde';
    }

    public static function getPluralLabel(): string
    {
        return 'EVU-Kunden';
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.timetable.navigation.group');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make('EVU-Kontakt')->schema([
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('short_code')
                        ->label('Kurzzeichen')
                        ->maxLength(20),
                ]),
                Grid::make(3)->schema([
                    Forms\Components\TextInput::make('contact_person')
                        ->label('Kontaktperson')
                        ->maxLength(255),
                    Forms\Components\TextInput::make('email')
                        ->label('E-Mail')
                        ->email()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('phone')
                        ->label('Telefon')
                        ->tel()
                        ->maxLength(50),
                ]),
                Grid::make(2)->schema([
                    Forms\Components\TextInput::make('license_number')
                        ->label('Lizenznummer')
                        ->maxLength(100),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Aktiv')
                        ->default(true),
                ]),
                Forms\Components\Textarea::make('address')
                    ->label('Adresse')
                    ->rows(2)
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('notes')
                    ->label('Notizen')
                    ->rows(2)
                    ->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('short_code')->label('Kürzel')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('contact_person')->label('Kontakt')->searchable(),
                Tables\Columns\TextColumn::make('email')->label('E-Mail')->searchable(),
                Tables\Columns\IconColumn::make('is_active')->label('Aktiv')->boolean(),
                Tables\Columns\IconColumn::make('trassenflix_company_id')
                    ->label('TF-Sync')
                    ->state(fn ($record) => (bool) $record->trassenflix_company_id)
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray')
                    ->tooltip(fn ($record) => $record->trassenflix_company_id
                        ? 'TrassenFlix-ID: '.$record->trassenflix_company_id
                        : 'Noch nicht synchronisiert'),
            ])
            ->defaultSort('name')
            ->actions([
                Actions\Action::make('sync_to_trassenflix')
                    ->label('An TrassenFlix senden')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('warning')
                    ->action(function (InfRailwayOperator $record) {
                        try {
                            app(TrassenFlixSyncService::class)->syncRailwayOperator($record, tenancy()->tenant);
                            $record->refresh();
                            Notification::make()->success()
                                ->title('Synchronisiert')
                                ->body('TrassenFlix-ID: '.($record->trassenflix_company_id ?? '–'))
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()->danger()->title('Fehler')->body($e->getMessage())->send();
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
