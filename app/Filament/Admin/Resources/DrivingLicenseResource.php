<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\DrivingLicenseResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\DrivingLicense;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class DrivingLicenseResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = DrivingLicense::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 9;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.driving_license.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.driving_license.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.driving_license.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.driving_license_details'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label(t('railsky.labels.employee'))
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                            ->searchable(['first_name', 'last_name', 'employee_number'])
                            ->required(),
                        Forms\Components\TextInput::make('license_number')
                            ->label(t('railsky.labels.license_number'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('status')
                            ->label(t('railsky.fields.status'))
                            ->options([
                                'valid' => __('railsky.options.status.valid'),
                                'expired' => __('railsky.options.status.expired'),
                                'suspended' => __('railsky.options.status.suspended'),
                                'revoked' => __('railsky.options.status.revoked'),
                            ])
                            ->default('valid')
                            ->required(),
                    ])->columns(2),

                Section::make(__('railsky.sections.date_and_authority'))
                    ->schema([
                        Forms\Components\DatePicker::make('issue_date')
                            ->label(t('railsky.labels.issue_date'))
                            ->required(),
                        Forms\Components\DatePicker::make('expiry_date')
                            ->label(t('railsky.labels.expiry_date'))
                            ->required()
                            ->after('issue_date'),
                        Forms\Components\TextInput::make('issuing_authority')
                            ->label(t('railsky.labels.issuing_authority'))
                            ->required()
                            ->maxLength(255),
                    ])->columns(3),

                Section::make(__('railsky.sections.documents'))
                    ->schema([
                        Forms\Components\FileUpload::make('document_path')
                            ->label(t('railsky.labels.driving_license_document'))
                            ->acceptedFileTypes(['application/pdf', 'image/*'])
                            ->directory('driving-licenses'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label(t('railsky.labels.employee_number'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(t('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->employee->first_name.' '.$record->employee->last_name)
                    ->searchable(['employee.first_name', 'employee.last_name']),
                Tables\Columns\TextColumn::make('license_number')
                    ->label(t('railsky.labels.license_number'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label(t('railsky.labels.expiry_date'))
                    ->date()
                    ->sortable()
                    ->color(fn ($record) => $record->isExpiring() ? 'warning' : ($record->expiry_date->isPast() ? 'danger' : 'success')),
                Tables\Columns\BadgeColumn::make('status')
                    ->label(t('railsky.fields.status'))
                    ->colors([
                        'success' => 'valid',
                        'danger' => ['expired', 'revoked'],
                        'warning' => 'suspended',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label(t('railsky.fields.status'))
                    ->options([
                        'valid' => __('railsky.options.status.valid'),
                        'expired' => __('railsky.options.status.expired'),
                        'suspended' => __('railsky.options.status.suspended'),
                        'revoked' => __('railsky.options.status.revoked'),
                    ]),
                Tables\Filters\Filter::make('expiring_soon')
                    ->label(t('railsky.labels.expiring_soon'))
                    ->query(fn (Builder $query): Builder => $query->whereBetween('expiry_date', [now(), now()->addDays(60)])),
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
            ->defaultSort('expiry_date');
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
            'index' => Pages\ListDrivingLicenses::route('/'),
            'create' => Pages\CreateDrivingLicense::route('/create'),
            'view' => Pages\ViewDrivingLicense::route('/{record}'),
            'edit' => Pages\EditDrivingLicense::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('employee', function ($query) {});
    }
}
