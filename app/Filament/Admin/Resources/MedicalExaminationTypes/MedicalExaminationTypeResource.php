<?php

namespace App\Filament\Admin\Resources\MedicalExaminationTypes;

use App\Filament\Admin\Resources\MedicalExaminationTypes\Pages\CreateMedicalExaminationType;
use App\Filament\Admin\Resources\MedicalExaminationTypes\Pages\EditMedicalExaminationType;
use App\Filament\Admin\Resources\MedicalExaminationTypes\Pages\ListMedicalExaminationTypes;
use App\Filament\Admin\Resources\MedicalExaminationTypes\Schemas\MedicalExaminationTypeForm;
use App\Filament\Admin\Resources\MedicalExaminationTypes\Tables\MedicalExaminationTypesTable;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\MedicalExaminationType;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class MedicalExaminationTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static ?string $model = MedicalExaminationType::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 5;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.medical_examination_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.medical_examination_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.medical_examination_type.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return MedicalExaminationTypeForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MedicalExaminationTypesTable::configure($table);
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
            'index' => ListMedicalExaminationTypes::route('/'),
            'create' => CreateMedicalExaminationType::route('/create'),
            'edit' => EditMedicalExaminationType::route('/{record}/edit'),
        ];
    }
}
