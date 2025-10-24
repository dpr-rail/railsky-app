<?php

namespace App\Filament\Resources\AuthorityReports;

use App\Filament\Resources\AuthorityReports\Pages\CreateAuthorityReport;
use App\Filament\Resources\AuthorityReports\Pages\EditAuthorityReport;
use App\Filament\Resources\AuthorityReports\Pages\ListAuthorityReports;
use App\Filament\Resources\AuthorityReports\Pages\ViewAuthorityReport;
use App\Filament\Resources\AuthorityReports\Schemas\AuthorityReportForm;
use App\Filament\Resources\AuthorityReports\Schemas\AuthorityReportInfolist;
use App\Filament\Resources\AuthorityReports\Tables\AuthorityReportsTable;
use App\Models\AuthorityReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class AuthorityReportResource extends Resource
{
    protected static ?string $model = AuthorityReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    public static function form(Schema $schema): Schema
    {
        return AuthorityReportForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AuthorityReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AuthorityReportsTable::configure($table);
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
            'index' => ListAuthorityReports::route('/'),
            'create' => CreateAuthorityReport::route('/create'),
            'view' => ViewAuthorityReport::route('/{record}'),
            'edit' => EditAuthorityReport::route('/{record}/edit'),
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
