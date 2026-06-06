<?php

namespace App\Filament\Admin\Resources\EmployeeFunctions;

use App\Filament\Admin\Resources\EmployeeFunctions\Pages\CreateEmployeeFunction;
use App\Filament\Admin\Resources\EmployeeFunctions\Pages\EditEmployeeFunction;
use App\Filament\Admin\Resources\EmployeeFunctions\Pages\ListEmployeeFunctions;
use App\Filament\Admin\Resources\EmployeeFunctions\Schemas\EmployeeFunctionForm;
use App\Filament\Admin\Resources\EmployeeFunctions\Tables\EmployeeFunctionsTable;
use App\Models\EmployeeFunction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class EmployeeFunctionResource extends Resource
{
    protected static ?string $model = EmployeeFunction::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'Funktionen';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return EmployeeFunctionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return EmployeeFunctionsTable::configure($table);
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
            'index' => ListEmployeeFunctions::route('/'),
            'create' => CreateEmployeeFunction::route('/create'),
            'edit' => EditEmployeeFunction::route('/{record}/edit'),
        ];
    }
}
