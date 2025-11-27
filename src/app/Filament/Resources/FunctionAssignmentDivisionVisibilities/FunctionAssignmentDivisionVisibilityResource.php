<?php

namespace App\Filament\Resources\FunctionAssignmentDivisionVisibilities;

use App\Filament\Resources\FunctionAssignmentDivisionVisibilities\Pages\CreateFunctionAssignmentDivisionVisibility;
use App\Filament\Resources\FunctionAssignmentDivisionVisibilities\Pages\EditFunctionAssignmentDivisionVisibility;
use App\Filament\Resources\FunctionAssignmentDivisionVisibilities\Pages\ListFunctionAssignmentDivisionVisibilities;
use App\Filament\Resources\FunctionAssignmentDivisionVisibilities\Schemas\FunctionAssignmentDivisionVisibilityForm;
use App\Filament\Resources\FunctionAssignmentDivisionVisibilities\Tables\FunctionAssignmentDivisionVisibilitiesTable;
use App\Models\FunctionAssignmentDivisionVisibility;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FunctionAssignmentDivisionVisibilityResource extends Resource
{
    protected static ?string $model = FunctionAssignmentDivisionVisibility::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return FunctionAssignmentDivisionVisibilityForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FunctionAssignmentDivisionVisibilitiesTable::configure($table);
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
            'index' => ListFunctionAssignmentDivisionVisibilities::route('/'),
            'create' => CreateFunctionAssignmentDivisionVisibility::route('/create'),
            'edit' => EditFunctionAssignmentDivisionVisibility::route('/{record}/edit'),
        ];
    }
}
