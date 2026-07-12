<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SuspensionReasonResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\SuspensionReason;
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

class SuspensionReasonResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = SuspensionReason::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.suspension_reason.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.suspension_reason.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.suspension_reason.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Sperrgrund Details')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label('Name (Deutsch)')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Textarea::make('description')
                            ->label('Beschreibung')
                            ->rows(3),
                        Forms\Components\Textarea::make('description_de')
                            ->label('Beschreibung (Deutsch)')
                            ->rows(3),
                        Forms\Components\Select::make('category')
                            ->label('Kategorie')
                            ->options(SuspensionReason::CATEGORIES)
                            ->required(),
                        Forms\Components\Select::make('severity_level')
                            ->label('Schweregrad')
                            ->options(SuspensionReason::SEVERITY_LEVELS)
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktiv')
                            ->default(true),
                    ])->columns(2),

                Section::make('Dauer und Überprüfung')
                    ->schema([
                        Forms\Components\TextInput::make('default_duration_days')
                            ->label('Standard-Dauer (Tage)')
                            ->numeric()
                            ->minValue(1),
                        Forms\Components\TextInput::make('max_duration_days')
                            ->label('Maximale Dauer (Tage)')
                            ->numeric()
                            ->minValue(1),
                        Forms\Components\Toggle::make('requires_review')
                            ->label('Überprüfung erforderlich')
                            ->reactive(),
                        Forms\Components\TextInput::make('automatic_review_interval_days')
                            ->label('Automatische Überprüfung (Tage)')
                            ->numeric()
                            ->visible(fn (callable $get) => $get('requires_review')),
                    ])->columns(2),

                Section::make('Einspruchsoptionen')
                    ->schema([
                        Forms\Components\Toggle::make('appeal_allowed')
                            ->label('Einspruch erlaubt')
                            ->reactive(),
                        Forms\Components\TextInput::make('appeal_period_days')
                            ->label('Einspruchsfrist (Tage)')
                            ->numeric()
                            ->visible(fn (callable $get) => $get('appeal_allowed')),
                        Forms\Components\TextInput::make('escalation_authority')
                            ->label('Eskalationsstelle')
                            ->maxLength(255),
                    ])->columns(3),

                Section::make('Vorlagen')
                    ->schema([
                        Forms\Components\Textarea::make('template_action_plan')
                            ->label('Vorlage Aktionsplan')
                            ->rows(4),
                        Forms\Components\Textarea::make('template_conditions')
                            ->label('Vorlage Wiedereinsetzungsbedingungen')
                            ->rows(4),
                    ])->columns(1),

                Section::make('Konfiguration')
                    ->schema([
                        Forms\Components\TextInput::make('sort_order')
                            ->label('Sortierreihenfolge')
                            ->numeric()
                            ->default(0),
                    ])->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('display_name')
                    ->label('Name')
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),
                Tables\Columns\TextColumn::make('code')
                    ->label('Code')
                    ->searchable(),
                Tables\Columns\SelectColumn::make('category')
                    ->label('Kategorie')
                    ->options(SuspensionReason::CATEGORIES),
                Tables\Columns\BadgeColumn::make('severity_level')
                    ->label('Schweregrad')
                    ->colors([
                        'success' => 'low',
                        'warning' => 'medium',
                        'danger' => ['high', 'critical'],
                    ]),
                Tables\Columns\TextColumn::make('default_duration_days')
                    ->label('Standard-Dauer')
                    ->suffix(' Tage'),
                Tables\Columns\IconColumn::make('requires_review')
                    ->label('Überprüfung')
                    ->boolean(),
                Tables\Columns\IconColumn::make('appeal_allowed')
                    ->label('Einspruch')
                    ->boolean(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label('Aktiv'),
                Tables\Columns\TextColumn::make('employeeSuspensions_count')
                    ->label('Verwendungen')
                    ->counts('employeeSuspensions'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Kategorie')
                    ->options(SuspensionReason::CATEGORIES),
                Tables\Filters\SelectFilter::make('severity_level')
                    ->label('Schweregrad')
                    ->options(SuspensionReason::SEVERITY_LEVELS),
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
            'index' => Pages\ListSuspensionReasons::route('/'),
            'create' => Pages\CreateSuspensionReason::route('/create'),
            'view' => Pages\ViewSuspensionReason::route('/{record}'),
            'edit' => Pages\EditSuspensionReason::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }
}
