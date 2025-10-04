<?php

namespace App\Filament\Resources\MonitoringEventTypes;

use App\Filament\Resources\MonitoringEventTypes\Pages\CreateMonitoringEventType;
use App\Filament\Resources\MonitoringEventTypes\Pages\EditMonitoringEventType;
use App\Filament\Resources\MonitoringEventTypes\Pages\ListMonitoringEventTypes;
use App\Filament\Resources\MonitoringEventTypes\Schemas\MonitoringEventTypeForm;
use App\Filament\Resources\MonitoringEventTypes\Tables\MonitoringEventTypesTable;
use App\Models\MonitoringEventType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MonitoringEventTypeResource extends Resource
{
    protected static ?string $model = MonitoringEventType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return MonitoringEventTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MonitoringEventTypesTable::configure($table);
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
            'index' => ListMonitoringEventTypes::route('/'),
            'create' => CreateMonitoringEventType::route('/create'),
            'edit' => EditMonitoringEventType::route('/{record}/edit'),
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
