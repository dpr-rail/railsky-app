<?php

namespace App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions;

use App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\Pages\CreateFunctionMonitoringEventTypePermission;
use App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\Pages\EditFunctionMonitoringEventTypePermission;
use App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\Pages\ListFunctionMonitoringEventTypePermissions;
use App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\Schemas\FunctionMonitoringEventTypePermissionForm;
use App\Filament\Admin\Resources\FunctionMonitoringEventTypePermissions\Tables\FunctionMonitoringEventTypePermissionsTable;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\FunctionMonitoringEventTypePermission;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class FunctionMonitoringEventTypePermissionResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = FunctionMonitoringEventTypePermission::class;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static ?string $navigationLabel = 'Function Permissions';

    protected static ?int $navigationSort = 100;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return FunctionMonitoringEventTypePermissionForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return FunctionMonitoringEventTypePermissionsTable::configure($table);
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
            'index' => ListFunctionMonitoringEventTypePermissions::route('/'),
            'create' => CreateFunctionMonitoringEventTypePermission::route('/create'),
            'edit' => EditFunctionMonitoringEventTypePermission::route('/{record}/edit'),
        ];
    }
}
