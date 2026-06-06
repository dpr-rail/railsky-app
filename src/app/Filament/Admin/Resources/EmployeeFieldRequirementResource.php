<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeFieldRequirementResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\EmployeeFieldRequirement;
use App\Models\EmployeeFunction;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class EmployeeFieldRequirementResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = EmployeeFieldRequirement::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false; // Core feature

    public static function getNavigationLabel(): string
    {
        return 'Feld-Konfiguration';
    }

    public static function getModelLabel(): string
    {
        return 'Feld-Anforderung';
    }

    public static function getPluralModelLabel(): string
    {
        return 'Feld-Anforderungen';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'Administration';
    }

    protected static ?int $navigationSort = 50;

    /**
     * Access control - only for tenant_admin users
     * Subscription check is handled by HasSubscriptionAccess trait
     */
    public static function canViewAny(): bool
    {
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        // Only tenant_admin can configure fields
        return $user->user_type === 'tenant_admin';
    }

    /**
     * Override to disable individual record authorization in tables
     * We check access at the resource level via canViewAny()
     */
    public static function canView($record): bool
    {
        return static::canViewAny();
    }

    public static function canEdit($record): bool
    {
        return static::canViewAny();
    }

    public static function canDelete($record): bool
    {
        return static::canViewAny();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Gültigkeitsbereich')
                    ->description('Legen Sie fest, ob diese Konfiguration tenantweit oder nur für eine spezifische Funktion gilt.')
                    ->schema([
                        Forms\Components\Select::make('employee_function_id')
                            ->label('Funktion')
                            ->options(EmployeeFunction::pluck('name', 'id'))
                            ->searchable()
                            ->nullable()
                            ->live()
                            ->afterStateUpdated(function ($state, callable $set) {
                                // Reset field_name when function changes
                                $set('field_name', null);
                            })
                            ->helperText('Leer lassen für tenantweit gültige Einstellung'),
                    ])
                    ->columns(1),

                Section::make('Feld-Details')
                    ->schema([
                        Forms\Components\Select::make('field_name')
                            ->label('Feld')
                            ->options(function (callable $get, $record) {
                                // Get selected function
                                $employeeFunctionId = $get('employee_function_id');

                                // Get all available fields
                                $allFields = EmployeeFieldRequirement::getAvailableFields();

                                // Get already configured fields for this scope
                                $query = EmployeeFieldRequirement::query();

                                if ($employeeFunctionId) {
                                    $query->where('employee_function_id', $employeeFunctionId);
                                } else {
                                    $query->whereNull('employee_function_id');
                                }

                                if ($record) {
                                    // Exclude current record when editing
                                    $query->where('id', '!=', $record->id);
                                }

                                $existingFields = $query->pluck('field_name')->toArray();

                                // Filter out already configured fields
                                return collect($allFields)
                                    ->reject(fn ($label, $fieldName) => in_array($fieldName, $existingFields))
                                    ->toArray();
                            })
                            ->required()
                            ->searchable()
                            ->preload()
                            ->live(onBlur: true)
                            ->helperText(function (callable $get) {
                                $fieldName = $get('field_name');
                                $employeeFunctionId = $get('employee_function_id');

                                if (! $fieldName) {
                                    return 'Wählen Sie das Mitarbeiterfeld aus';
                                }

                                // Check opposite context
                                $query = EmployeeFieldRequirement::where('field_name', $fieldName);

                                if ($employeeFunctionId) {
                                    // We're configuring for a function, check if it exists tenant-wide
                                    $conflict = $query->whereNull('employee_function_id')->first();
                                    if ($conflict) {
                                        return new \Illuminate\Support\HtmlString('<span class="text-danger-600 font-semibold">⚠️ Dieses Feld ist bereits tenantweit definiert. Die funktionsspezifische Einstellung überschreibt die tenantweit-Einstellung für diese Funktion.</span>');
                                    }
                                } else {
                                    // We're configuring tenant-wide, check if it exists for any function
                                    $conflict = $query->whereNotNull('employee_function_id')->with('employeeFunction')->first();
                                    if ($conflict) {
                                        $functionName = $conflict->employeeFunction?->name ?? 'unbekannte Funktion';

                                        return new \Illuminate\Support\HtmlString('<span class="text-danger-600 font-semibold">⚠️ Dieses Feld ist bereits für die Funktion "'.$functionName.'" spezifisch definiert. Die funktionsspezifische Einstellung hat Vorrang vor der tenantweiten Einstellung.</span>');
                                    }
                                }

                                return 'Wählen Sie das Mitarbeiterfeld aus';
                            }),

                        Forms\Components\Select::make('requirement_level')
                            ->label('Anforderungsstufe')
                            ->options([
                                EmployeeFieldRequirement::LEVEL_HIDDEN => 'Versteckt - Feld wird nicht angezeigt',
                                EmployeeFieldRequirement::LEVEL_OPTIONAL => 'Optional - Feld kann ausgefüllt werden',
                                EmployeeFieldRequirement::LEVEL_REQUIRED => 'Pflichtfeld - Muss ausgefüllt werden',
                            ])
                            ->default(EmployeeFieldRequirement::LEVEL_OPTIONAL)
                            ->required()
                            ->live(),

                        Forms\Components\TextInput::make('display_order')
                            ->label('Anzeigereihenfolge')
                            ->numeric()
                            ->default(0)
                            ->helperText('Kleinere Zahlen werden zuerst angezeigt'),

                        Forms\Components\Textarea::make('description')
                            ->label('Beschreibung')
                            ->rows(2)
                            ->columnSpanFull()
                            ->helperText('Optionale Erklärung für den Benutzer'),
                    ])
                    ->columns(2),

                Section::make('Erweiterte Validierung')
                    ->description('Zusätzliche Validierungsregeln (JSON-Format)')
                    ->schema([
                        Forms\Components\KeyValue::make('validation_rules')
                            ->label('Validierungsregeln')
                            ->keyLabel('Regel')
                            ->valueLabel('Wert')
                            ->helperText('Beispiel: "min" => "1", "max" => "100"'),
                    ])
                    ->collapsed()
                    ->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('employeeFunction'))
            ->columns([
                Tables\Columns\TextColumn::make('field_label')
                    ->label('Feld')
                    ->searchable(query: function ($query, $search) {
                        return $query->where('field_name', 'like', "%{$search}%");
                    })
                    ->sortable(query: function ($query, $direction) {
                        return $query->orderBy('field_name', $direction);
                    }),

                Tables\Columns\TextColumn::make('scope_description')
                    ->label('Gültigkeitsbereich')
                    ->badge()
                    ->color(fn ($record) => $record->isTenantWide() ? 'success' : 'info'),

                Tables\Columns\TextColumn::make('requirement_level')
                    ->label('Anforderung')
                    ->badge()
                    ->formatStateUsing(fn ($state) => match ($state) {
                        EmployeeFieldRequirement::LEVEL_HIDDEN => 'Versteckt',
                        EmployeeFieldRequirement::LEVEL_OPTIONAL => 'Optional',
                        EmployeeFieldRequirement::LEVEL_REQUIRED => 'Pflicht',
                        default => $state,
                    })
                    ->color(fn ($state) => match ($state) {
                        EmployeeFieldRequirement::LEVEL_HIDDEN => 'danger',
                        EmployeeFieldRequirement::LEVEL_OPTIONAL => 'warning',
                        EmployeeFieldRequirement::LEVEL_REQUIRED => 'success',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('display_order')
                    ->label('Reihenfolge')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt am')
                    ->dateTime('d.m.Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('employee_function_id')
                    ->label('Funktion')
                    ->options(fn () => [
                        'null' => 'Tenantweit',
                        ...EmployeeFunction::pluck('name', 'id')->toArray(),
                    ])
                    ->query(function ($query, $state) {
                        if ($state['value'] === 'null') {
                            return $query->whereNull('employee_function_id');
                        }

                        return $query->where('employee_function_id', $state['value']);
                    }),

                Tables\Filters\SelectFilter::make('requirement_level')
                    ->label('Anforderungsstufe')
                    ->options([
                        EmployeeFieldRequirement::LEVEL_HIDDEN => 'Versteckt',
                        EmployeeFieldRequirement::LEVEL_OPTIONAL => 'Optional',
                        EmployeeFieldRequirement::LEVEL_REQUIRED => 'Pflicht',
                    ]),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('display_order', 'asc')
            ->paginated([10, 25, 50, 100])
            ->defaultPaginationPageOption(25);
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
            'index' => Pages\ListEmployeeFieldRequirements::route('/'),
            'create' => Pages\CreateEmployeeFieldRequirement::route('/create'),
            'edit' => Pages\EditEmployeeFieldRequirement::route('/{record}/edit'),
        ];
    }
}
