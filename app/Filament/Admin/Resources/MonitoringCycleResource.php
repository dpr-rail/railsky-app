<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\MonitoringCycleResource\Pages;
use App\Models\MonitoringCycle;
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

class MonitoringCycleResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = MonitoringCycle::class;
    protected static ?string $requiredModule = 'personal_management';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-clock";

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.monitoring_cycle.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.monitoring_cycle.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.monitoring_cycle.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Überwachungszyklus Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->alphaDash(),
                        Forms\Components\Textarea::make('description')
                            ->label('Beschreibung')
                            ->rows(3),
                        Forms\Components\TextInput::make('frequency_months')
                            ->label('Häufigkeit (Monate)')
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->maxValue(60)
                            ->default(12),
                    ])->columns(2),


                Section::make('Konfiguration')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktiv')
                            ->default(true),
                        Forms\Components\Toggle::make('requires_external_assessor')
                            ->label('Externer Bewerter erforderlich'),
                        Forms\Components\TextInput::make('notification_days_before')
                            ->label('Benachrichtigung (Tage vorher)')
                            ->numeric()
                            ->default(30),
                        Forms\Components\TextInput::make('min_score_threshold')
                            ->label('Mindestpunktzahl')
                            ->numeric()
                            ->step(0.1)
                            ->default(0),
                        Forms\Components\TextInput::make('max_score_threshold')
                            ->label('Maximalpunktzahl')
                            ->numeric()
                            ->step(0.1)
                            ->default(100),
                        Forms\Components\FileUpload::make('template_file')
                            ->label('Vorlagendatei')
                            ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']),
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
                Tables\Columns\TextColumn::make('frequency_months')
                    ->label('Häufigkeit')
                    ->suffix(' Monate')
                    ->sortable(),
                Tables\Columns\IconColumn::make('requires_external_assessor')
                    ->label('Externer Bewerter')
                    ->boolean(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('Aktiv'),
                Tables\Columns\TextColumn::make('employeeMonitorings_count')
                    ->label('Überwachungen')
                    ->counts('employeeMonitorings'),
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
                ]),
            ])
            ->defaultSort('name');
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
            'index' => Pages\ListMonitoringCycles::route('/'),
            'create' => Pages\CreateMonitoringCycle::route('/create'),
            'view' => Pages\ViewMonitoringCycle::route('/{record}'),
            'edit' => Pages\EditMonitoringCycle::route('/{record}/edit'),
            'events' => Pages\ManageMonitoringCycleEvents::route('/{record}/events'),
        ];
    }

}