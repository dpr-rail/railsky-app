<?php

namespace App\Filament\Resources\ActionPlanTaskTypes;

use App\Filament\Resources\ActionPlanTaskTypes\Pages\CreateActionPlanTaskType;
use App\Filament\Resources\ActionPlanTaskTypes\Pages\EditActionPlanTaskType;
use App\Filament\Resources\ActionPlanTaskTypes\Pages\ListActionPlanTaskTypes;
use App\Filament\Resources\ActionPlanTaskTypes\Schemas\ActionPlanTaskTypeForm;
use App\Filament\Resources\ActionPlanTaskTypes\Tables\ActionPlanTaskTypesTable;
use App\Models\ActionPlanTaskType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ActionPlanTaskTypeResource extends Resource
{
    protected static ?string $model = ActionPlanTaskType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return ActionPlanTaskTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ActionPlanTaskTypesTable::configure($table);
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
            'index' => ListActionPlanTaskTypes::route('/'),
            'create' => CreateActionPlanTaskType::route('/create'),
            'edit' => EditActionPlanTaskType::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
