<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasEmployeeAccessControl;
use App\Filament\Concerns\HasModuleAccess;
use App\Filament\Forms\Components\PassportPhotoCrop;
use App\Models\Employee;
use App\Models\Nationality;
use App\Models\Settings;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
// Infolists temporarily disabled
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeeResource extends Resource
{
    use HasActiveDivisionScope, HasEmployeeAccessControl, HasModuleAccess {
        HasEmployeeAccessControl::canView insteadof HasModuleAccess;
        HasEmployeeAccessControl::canEdit insteadof HasModuleAccess;
        HasEmployeeAccessControl::canDelete insteadof HasModuleAccess;
        HasEmployeeAccessControl::getEloquentQuery as getAccessControlledQuery;
    }

    // Employee itself holds the column directly (not via an 'employee' relation).
    protected static function getActiveDivisionScopeColumn(): string
    {
        return 'operational_division_id';
    }

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 1;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.employee.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.employee.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.employee.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make(__('railsky.labels.employee_data'))
                    ->tabs([
                        Tabs\Tab::make(__('railsky.labels.master_data'))
                            ->schema([
                                Section::make(__('railsky.sections.personal_data'))
                                    ->schema([
                                        Forms\Components\TextInput::make('employee_number')
                                            ->label(t('railsky.labels.employee_number'))
                                            ->required()
                                            ->unique(ignoreRecord: true),
                                        Forms\Components\Select::make('user_id')
                                            ->label(t('railsky.labels.linked_user'))
                                            ->relationship('user', 'name')
                                            ->searchable(['name', 'email'])
                                            ->getOptionLabelFromRecordUsing(fn ($record) => $record ? "{$record->name} ({$record->email})" : null)
                                            ->preload()
                                            ->nullable()
                                            ->helperText(t('railsky.help.link_employee_to_user')),
                                        Forms\Components\TextInput::make('first_name')
                                            ->label(t('railsky.labels.first_name'))
                                            ->required(),
                                        Forms\Components\TextInput::make('last_name')
                                            ->label(t('railsky.labels.last_name'))
                                            ->required(),
                                        Forms\Components\TextInput::make('title')
                                            ->label(t('railsky.labels.title')),
                                        Forms\Components\DatePicker::make('birth_date')
                                            ->label(t('railsky.labels.birth_date'))
                                            ->required(),
                                        Forms\Components\TextInput::make('birth_place')
                                            ->label(t('railsky.labels.birth_place')),
                                        Forms\Components\Select::make('nationality_code')
                                            ->label(t('railsky.labels.nationality'))
                                            ->options(Nationality::getForSelect())
                                            ->searchable()
                                            ->required()
                                            ->default(fn () => Settings::current()->default_nationality_code ?? 'DE'),
                                        Forms\Components\Select::make('gender')
                                            ->label(t('railsky.labels.gender'))
                                            ->options([
                                                'male' => __('railsky.options.gender.male'),
                                                'female' => __('railsky.options.gender.female'),
                                                'other' => __('railsky.options.gender.other'),
                                            ])
                                            ->required(),
                                        PassportPhotoCrop::make('passport_photo')
                                            ->label(t('railsky.labels.passport_photo'))
                                            ->directory('passport-photos')
                                            ->maxSize(5120)
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                                            ->columnSpanFull(),
                                    ])->columns(2),

                                Section::make(__('railsky.sections.contact_data'))
                                    ->schema([
                                        Forms\Components\TextInput::make('email')
                                            ->label(t('railsky.labels.email'))
                                            ->email()
                                            ->required(),
                                        Forms\Components\TextInput::make('phone')
                                            ->label(t('railsky.labels.phone'))
                                            ->tel()
                                            ->required(),
                                        Forms\Components\TextInput::make('mobile')
                                            ->label(t('railsky.labels.mobile'))
                                            ->tel(),
                                        Forms\Components\TextInput::make('emergency_contact')
                                            ->label(t('railsky.labels.emergency_contact')),
                                        Forms\Components\TextInput::make('emergency_phone')
                                            ->label(t('railsky.labels.emergency_phone'))
                                            ->tel(),
                                    ])->columns(2),

                                Section::make(__('railsky.sections.address'))
                                    ->schema([
                                        Forms\Components\TextInput::make('street')
                                            ->label(t('railsky.labels.street'))
                                            ->required(),
                                        Forms\Components\TextInput::make('house_number')
                                            ->label(t('railsky.labels.house_number'))
                                            ->required(),
                                        Forms\Components\TextInput::make('postal_code')
                                            ->label(t('railsky.labels.postal_code'))
                                            ->required(),
                                        Forms\Components\TextInput::make('city')
                                            ->label(t('railsky.labels.city'))
                                            ->required(),
                                        Forms\Components\TextInput::make('country')
                                            ->label(t('railsky.labels.country'))
                                            ->default('Germany'),
                                    ])->columns(3),
                            ]),

                        Tabs\Tab::make(__('railsky.labels.employment'))
                            ->schema([
                                Section::make(__('railsky.sections.employment_data'))
                                    ->schema([
                                        Forms\Components\Select::make('operational_division_id')
                                            ->label(t('railsky.labels.operational_division'))
                                            ->relationship('operationalDivision', 'name')
                                            ->required(),
                                        Forms\Components\Select::make('deployment_location_id')
                                            ->label(t('railsky.labels.deployment_location'))
                                            ->relationship('deploymentLocation', 'name')
                                            ->required(),
                                        Forms\Components\DatePicker::make('entry_date')
                                            ->label(t('railsky.labels.entry_date'))
                                            ->required(),
                                        Forms\Components\DatePicker::make('exit_date')
                                            ->label(t('railsky.labels.exit_date')),
                                        Forms\Components\Select::make('employment_type')
                                            ->label(t('railsky.labels.employment_type'))
                                            ->options([
                                                'full_time' => __('railsky.options.employment_type.full_time'),
                                                'part_time' => __('railsky.options.employment_type.part_time'),
                                                'mini_job' => __('railsky.options.employment_type.mini_job'),
                                                'working_student' => __('railsky.options.employment_type.working_student'),
                                                'apprentice' => __('railsky.options.employment_type.apprentice'),
                                                'intern' => __('railsky.options.employment_type.intern'),
                                            ])
                                            ->required(),
                                        Forms\Components\Select::make('contract_type')
                                            ->label(t('railsky.labels.contract_type'))
                                            ->options([
                                                'permanent' => __('railsky.options.contract_type.permanent'),
                                                'temporary' => __('railsky.options.contract_type.temporary'),
                                                'freelance' => __('railsky.options.contract_type.freelance'),
                                            ])
                                            ->required(),
                                        Forms\Components\DatePicker::make('contract_end_date')
                                            ->label(t('railsky.labels.contract_end_date')),
                                        Forms\Components\TextInput::make('weekly_hours')
                                            ->label(t('railsky.labels.weekly_hours'))
                                            ->numeric()
                                            ->step(0.5)
                                            ->required(),
                                        Forms\Components\TextInput::make('vacation_days')
                                            ->label(t('railsky.labels.vacation_days'))
                                            ->numeric()
                                            ->default(30),
                                        Forms\Components\TextInput::make('department')
                                            ->label(t('railsky.labels.department')),
                                        Forms\Components\TextInput::make('position')
                                            ->label(t('railsky.labels.position'))
                                            ->required(),
                                        Forms\Components\Select::make('supervisor_id')
                                            ->label(t('railsky.labels.supervisor'))
                                            ->relationship('supervisor', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->first_name} {$record->last_name}"),
                                        Forms\Components\Select::make('status')
                                            ->label(t('railsky.labels.status'))
                                            ->options([
                                                'active' => __('railsky.options.status.active'),
                                                'inactive' => __('railsky.options.status.inactive'),
                                                'suspended' => __('railsky.options.status.suspended'),
                                                'terminated' => __('railsky.options.status.terminated'),
                                            ])
                                            ->default('active')
                                            ->required(),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(__('railsky.labels.notes'))
                            ->schema([
                                Forms\Components\Textarea::make('notes')
                                    ->label(t('railsky.labels.notes'))
                                    ->rows(5),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\TextColumn::make('employee_number')
                    ->label(t('railsky.labels.employee_number'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('first_name')
                    ->label(t('railsky.labels.first_name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('last_name')
                    ->label(t('railsky.labels.last_name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('position')
                    ->label(t('railsky.labels.position'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.email')
                    ->label(t('railsky.labels.linked_user'))
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('department')
                    ->label(t('railsky.labels.department'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('operationalDivision.name')
                    ->label(t('railsky.labels.operational_division'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('deploymentLocation.name')
                    ->label(t('railsky.labels.deployment_location'))
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->label(t('railsky.labels.status'))
                    ->colors([
                        'success' => 'active',
                        'warning' => 'inactive',
                        'danger' => ['suspended', 'terminated'],
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => __('railsky.options.status.active'),
                        'inactive' => __('railsky.options.status.inactive'),
                        'suspended' => __('railsky.options.status.suspended'),
                        'terminated' => __('railsky.options.status.terminated'),
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('entry_date')
                    ->label(t('railsky.labels.entry_date'))
                    ->date()
                    ->sortable(),
            ])
            ->recordActionsPosition(RecordActionsPosition::BeforeColumns)
            ->filters([
                Tables\Filters\Filter::make('last_name')
                    ->form([
                        Forms\Components\TextInput::make('last_name')
                            ->label(t('railsky.labels.last_name'))
                            ->placeholder(__('railsky.placeholders.search_by_surname')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['last_name'],
                            fn (Builder $query, $value): Builder => $query->where('last_name', 'ILIKE', "%{$value}%")
                        );
                    }),
                Tables\Filters\SelectFilter::make('status')
                    ->label(t('railsky.labels.status'))
                    ->options([
                        'active' => __('railsky.options.status.active'),
                        'inactive' => __('railsky.options.status.inactive'),
                        'suspended' => __('railsky.options.status.suspended'),
                        'terminated' => __('railsky.options.status.terminated'),
                    ]),
                Tables\Filters\SelectFilter::make('operational_division_id')
                    ->label(t('railsky.labels.operational_division'))
                    ->relationship('operationalDivision', 'name'),
                Tables\Filters\SelectFilter::make('deployment_location_id')
                    ->label(t('railsky.labels.deployment_location'))
                    ->relationship('deploymentLocation', 'name'),
                Tables\Filters\Filter::make('entry_date')
                    ->form([
                        Forms\Components\DatePicker::make('entry_from')
                            ->label(t('railsky.labels.entry_from')),
                        Forms\Components\DatePicker::make('entry_until')
                            ->label(t('railsky.labels.entry_until')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['entry_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('entry_date', '>=', $date),
                            )
                            ->when(
                                $data['entry_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('entry_date', '<=', $date),
                            );
                    }),
            ])
            ->recordActions([
                Actions\ViewAction::make()
                    ->iconButton(),
                Actions\EditAction::make()
                    ->iconButton(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    // Infolist temporarily disabled due to import issues
    // The view page will show the form fields in read-only mode instead

    public static function getRelations(): array
    {
        return [
            // No tabs in main employee view - use separate overview page
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEmployees::route('/'),
            'create' => Pages\CreateEmployee::route('/create'),
            'view' => Pages\ViewEmployee::route('/{record}'),
            'overview' => Pages\EmployeeOverview::route('/{record}/overview'),
            'edit' => Pages\EditEmployee::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = static::getAccessControlledQuery();

        // Apply session filters from the search widget (don't clear them immediately)
        if (session()->has('employee_search_filters')) {
            $filters = session()->get('employee_search_filters');

            // Debug: Log the filters being applied
            \Log::info('Employee search filters applied:', $filters);

            if (! empty($filters['last_name'])) {
                $query->where('last_name', 'ILIKE', '%'.$filters['last_name'].'%');
                \Log::info('Applied last_name filter: '.$filters['last_name']);
            }

            if (! empty($filters['operational_division_id'])) {
                $query->where('operational_division_id', $filters['operational_division_id']);
                \Log::info('Applied operational_division_id filter: '.$filters['operational_division_id']);
            }

            if (! empty($filters['deployment_location_id'])) {
                $query->where('deployment_location_id', $filters['deployment_location_id']);
                \Log::info('Applied deployment_location_id filter: '.$filters['deployment_location_id']);
            }

            if (! empty($filters['employee_function_id'])) {
                $query->whereHas('employeeFunctionAssignments', function ($subQuery) use ($filters) {
                    $subQuery->where('employee_function_id', $filters['employee_function_id'])
                        ->where('is_active', true);
                });
                \Log::info('Applied employee_function_id filter: '.$filters['employee_function_id']);
            }
        } else {
            \Log::info('No employee search filters found in session');
        }

        return $query;
    }
}
