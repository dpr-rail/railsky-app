<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeFunctionResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\EmployeeFunction;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeeFunctionResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = EmployeeFunction::class;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.employee_function.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.employee_function.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.employee_function.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Funktionsdetails')
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(10),
                        Forms\Components\TextInput::make('name')
                            ->label('Name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label('Beschreibung')
                            ->rows(3),
                        Forms\Components\Toggle::make('is_driver_function')
                            ->label('Triebfahrzeugführer-Funktion')
                            ->helperText(__('railsky.help.requires_driver_qualification')),
                        Forms\Components\Toggle::make('requires_medical_exam')
                            ->label('Medizinische Untersuchung erforderlich')
                            ->default(true),
                        Forms\Components\Toggle::make('is_safety_critical')
                            ->label('Sicherheitskritisch')
                            ->default(false),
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
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_driver_function')
                    ->label('TF-Funktion')
                    ->boolean(),
                Tables\Columns\IconColumn::make('requires_medical_exam')
                    ->label('Med. Untersuchung')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_safety_critical')
                    ->label('Sicherheitskritisch')
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktiv')
                    ->boolean(),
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
                Tables\Filters\TernaryFilter::make('is_driver_function')
                    ->label('Triebfahrzeugführer-Funktion'),
                Tables\Filters\TernaryFilter::make('requires_medical_exam')
                    ->label('Medizinische Untersuchung erforderlich'),
                Tables\Filters\TernaryFilter::make('is_safety_critical')
                    ->label('Sicherheitskritisch'),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Aktiv'),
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
            'index' => Pages\ListEmployeeFunctions::route('/'),
            'create' => Pages\CreateEmployeeFunction::route('/create'),
            'view' => Pages\ViewEmployeeFunction::route('/{record}'),
            'edit' => Pages\EditEmployeeFunction::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }
}
