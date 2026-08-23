<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeFunctionResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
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
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = EmployeeFunction::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 3;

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
                Section::make(__('railsky.sections.function_details'))
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label(t('railsky.labels.code'))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(10),
                        Forms\Components\TextInput::make('name')
                            ->label(t('railsky.fields.name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label(t('railsky.fields.description'))
                            ->rows(3),
                        Forms\Components\Toggle::make('is_driver_function')
                            ->label(t('railsky.labels.driver_function'))
                            ->helperText(t('railsky.help.requires_driver_qualification')),
                        Forms\Components\Toggle::make('requires_medical_exam')
                            ->label(t('railsky.labels.requires_medical_exam'))
                            ->default(true),
                        Forms\Components\Toggle::make('requires_qualifications')
                            ->label(t('railsky.labels.requires_qualifications'))
                            ->helperText(t('railsky.help.requires_qualifications'))
                            ->default(true),
                        Forms\Components\Toggle::make('requires_language_skills')
                            ->label(t('railsky.labels.requires_language_skills'))
                            ->helperText(t('railsky.help.requires_language_skills'))
                            ->default(true),
                        Forms\Components\Toggle::make('requires_monitoring')
                            ->label(t('railsky.labels.requires_monitoring'))
                            ->helperText(t('railsky.help.requires_monitoring'))
                            ->default(true),
                        Forms\Components\Toggle::make('is_safety_critical')
                            ->label(t('railsky.labels.safety_critical'))
                            ->default(false),
                        Forms\Components\Toggle::make('is_active')
                            ->label(t('railsky.fields.active'))
                            ->default(true),
                        Forms\Components\TextInput::make('sort_order')
                            ->label(t('railsky.labels.sort_order'))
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
                    ->label(t('railsky.labels.code'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('name')
                    ->label(t('railsky.fields.name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\IconColumn::make('is_driver_function')
                    ->label(t('railsky.labels.driver_function_short'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('requires_medical_exam')
                    ->label(t('railsky.labels.medical_exam_short'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('requires_qualifications')
                    ->label(t('railsky.labels.requires_qualifications'))
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('requires_language_skills')
                    ->label(t('railsky.labels.requires_language_skills'))
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('requires_monitoring')
                    ->label(t('railsky.labels.requires_monitoring'))
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_safety_critical')
                    ->label(t('railsky.labels.safety_critical'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('is_active')
                    ->label(t('railsky.fields.active'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label(t('railsky.labels.order'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(t('railsky.fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_driver_function')
                    ->label(t('railsky.labels.driver_function')),
                Tables\Filters\TernaryFilter::make('requires_medical_exam')
                    ->label(t('railsky.labels.requires_medical_exam')),
                Tables\Filters\TernaryFilter::make('is_safety_critical')
                    ->label(t('railsky.labels.safety_critical')),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(t('railsky.fields.active')),
            ])
            ->recordActions([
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
