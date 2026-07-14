<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\TrainingManagerFunctionAssignmentResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\TrainingManagerFunctionAssignment;
use App\Models\User;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class TrainingManagerFunctionAssignmentResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'training_management';

    protected static ?string $model = TrainingManagerFunctionAssignment::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-users';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.training');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.training.resources.training_manager_function_assignment.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.training.resources.training_manager_function_assignment.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.training.resources.training_manager_function_assignment.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Assignment Details')
                    ->description('Assign a Training Manager user to supervise training for a specific employee function.')
                    ->schema([
                        Forms\Components\Select::make('user_id')
                            ->label('Training Manager')
                            ->options(function () {
                                try {
                                    return User::role('TrainingManager')->pluck('name', 'id');
                                } catch (\Spatie\Permission\Exceptions\RoleDoesNotExist $e) {
                                    return [];
                                }
                            })
                            ->required()
                            ->searchable()
                            ->preload()
                            ->helperText('Select the user who will manage training for this function'),

                        Forms\Components\Select::make('employee_function_id')
                            ->relationship('employeeFunction', 'name')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label('Employee Function')
                            ->helperText('The function this training manager will supervise (e.g., Triebfahrzeugführer, Customer Service)'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->searchable()
                    ->sortable()
                    ->label('Training Manager'),

                Tables\Columns\TextColumn::make('user.email')
                    ->searchable()
                    ->label('Email')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('employeeFunction.name')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->color('success')
                    ->label('Assigned Function'),

                Tables\Columns\TextColumn::make('employeeFunction.code')
                    ->searchable()
                    ->badge()
                    ->label('Function Code')
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->label('Assigned At'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('user_id')
                    ->label('Training Manager')
                    ->options(function () {
                        try {
                            return User::role('TrainingManager')->pluck('name', 'id');
                        } catch (\Spatie\Permission\Exceptions\RoleDoesNotExist $e) {
                            return [];
                        }
                    })
                    ->searchable(),

                Tables\Filters\SelectFilter::make('employee_function_id')
                    ->relationship('employeeFunction', 'name')
                    ->searchable()
                    ->label('Function'),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('user.name');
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
            'index' => Pages\ListTrainingManagerFunctionAssignments::route('/'),
            'create' => Pages\CreateTrainingManagerFunctionAssignment::route('/create'),
            'edit' => Pages\EditTrainingManagerFunctionAssignment::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }
}
