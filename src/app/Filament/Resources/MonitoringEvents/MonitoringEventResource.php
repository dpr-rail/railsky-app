<?php

namespace App\Filament\Resources\MonitoringEvents;

use App\Filament\Resources\MonitoringEvents\Pages\CreateMonitoringEvent;
use App\Filament\Resources\MonitoringEvents\Pages\EditMonitoringEvent;
use App\Filament\Resources\MonitoringEvents\Pages\ListMonitoringEvents;
use App\Filament\Resources\MonitoringEvents\Schemas\MonitoringEventForm;
use App\Filament\Resources\MonitoringEvents\Tables\MonitoringEventsTable;
use App\Models\MonitoringEvent;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class MonitoringEventResource extends Resource
{
    protected static ?string $model = MonitoringEvent::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return MonitoringEventForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MonitoringEventsTable::configure($table);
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
            'index' => ListMonitoringEvents::route('/'),
            'create' => CreateMonitoringEvent::route('/create'),
            'edit' => EditMonitoringEvent::route('/{record}/edit'),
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
