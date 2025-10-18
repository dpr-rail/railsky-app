<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\DrivingLicenseResource\Pages;
use App\Models\DrivingLicense;
use App\Models\Employee;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;

class DrivingLicenseResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = DrivingLicense::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = null;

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
                Section::make('Führerschein Details')
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label('Mitarbeiter')
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                            ->searchable(['first_name', 'last_name', 'employee_number'])
                            ->required(),
                        Forms\Components\TextInput::make('license_number')
                            ->label('Führerscheinnummer')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'valid' => 'Gültig',
                                'expired' => 'Abgelaufen',
                                'suspended' => 'Entzogen',
                                'revoked' => 'Widerrufen',
                            ])
                            ->default('valid')
                            ->required(),
                    ])->columns(2),

                Section::make('Datum und Behörde')
                    ->schema([
                        Forms\Components\DatePicker::make('issue_date')
                            ->label('Ausstellungsdatum')
                            ->required(),
                        Forms\Components\DatePicker::make('expiry_date')
                            ->label('Ablaufdatum')
                            ->required()
                            ->after('issue_date'),
                        Forms\Components\TextInput::make('issuing_authority')
                            ->label('Ausstellende Behörde')
                            ->required()
                            ->maxLength(255),
                    ])->columns(3),


                Section::make('Dokumente')
                    ->schema([
                        Forms\Components\FileUpload::make('document_path')
                            ->label('Führerschein-Dokument')
                            ->acceptedFileTypes(['application/pdf', 'image/*'])
                            ->directory('driving-licenses'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label('Mitarbeiter Nr.')
                    ->searchable(),
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label('Name')
                    ->getStateUsing(fn ($record) => $record->employee->first_name . ' ' . $record->employee->last_name)
                    ->searchable(['employee.first_name', 'employee.last_name']),
                Tables\Columns\TextColumn::make('license_number')
                    ->label('Führerscheinnummer')
                    ->searchable(),
                Tables\Columns\TextColumn::make('expiry_date')
                    ->label('Ablaufdatum')
                    ->date()
                    ->sortable()
                    ->color(fn ($record) => $record->isExpiring() ? 'warning' : ($record->expiry_date->isPast() ? 'danger' : 'success')),
                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'valid',
                        'danger' => ['expired', 'revoked'],
                        'warning' => 'suspended',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'valid' => 'Gültig',
                        'expired' => 'Abgelaufen',
                        'suspended' => 'Entzogen',
                        'revoked' => 'Widerrufen',
                    ]),
                Tables\Filters\Filter::make('expiring_soon')
                    ->label('Läuft bald ab')
                    ->query(fn (Builder $query): Builder => $query->whereBetween('expiry_date', [now(), now()->addDays(60)])),
            ])
            ->actions([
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
            ->whereHas('employee', function ($query) {
                $query->where('tenant_id', auth()->user()?->tenant_id);
            });
    }
}