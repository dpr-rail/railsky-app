<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\EmployeeResource\Pages;
use App\Filament\Concerns\HasEmployeeAccessControl;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\Employee;
use App\Models\Translation;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Schema;
use Filament\Tables;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
// Infolists temporarily disabled
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EmployeeResource extends Resource
{
    use HasEmployeeAccessControl, HasModuleAccess {
        HasEmployeeAccessControl::canView insteadof HasModuleAccess;
        HasEmployeeAccessControl::canEdit insteadof HasModuleAccess;
        HasEmployeeAccessControl::canDelete insteadof HasModuleAccess;
    }

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = Employee::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return Translation::getTranslation('railsky.resources.employee.navigation_label', 'Employees');
    }

    public static function getLabel(): string
    {
        return Translation::getTranslation('railsky.resources.employee.label', 'Employee');
    }

    public static function getPluralLabel(): string
    {
        return Translation::getTranslation('railsky.resources.employee.plural_label', 'Employees');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Tabs::make(Translation::getTranslation('railsky.labels.employee_data', 'Employee Data'))
                    ->tabs([
                        Tabs\Tab::make(Translation::getTranslation('railsky.labels.master_data', 'Master Data'))
                            ->schema([
                                Section::make(Translation::getTranslation('railsky.sections.personal_data', 'Personal Data'))
                                    ->schema([
                                        Forms\Components\TextInput::make('employee_number')
                                            ->label(Translation::getTranslation('railsky.labels.employee_number', 'Employee Number'))
                                            ->required()
                                            ->unique(ignoreRecord: true),
                                        Forms\Components\Select::make('user_id')
                                            ->label(Translation::getTranslation('railsky.labels.linked_user', 'Linked User'))
                                            ->relationship('user', 'name')
                                            ->searchable(['name', 'email'])
                                            ->getOptionLabelFromRecordUsing(fn ($record) => $record ? "{$record->name} ({$record->email})" : null)
                                            ->preload()
                                            ->nullable()
                                            ->helperText(Translation::getTranslation('railsky.help.link_employee_to_user', 'Link this employee to a user account for app access')),
                                        Forms\Components\TextInput::make('first_name')
                                            ->label(Translation::getTranslation('railsky.labels.first_name', 'First Name'))
                                            ->required(),
                                        Forms\Components\TextInput::make('last_name')
                                            ->label(Translation::getTranslation('railsky.labels.last_name', 'Last Name'))
                                            ->required(),
                                        Forms\Components\TextInput::make('title')
                                            ->label(Translation::getTranslation('railsky.labels.title', 'Title')),
                                        Forms\Components\DatePicker::make('birth_date')
                                            ->label(Translation::getTranslation('railsky.labels.birth_date', 'Birth Date'))
                                            ->required(),
                                        Forms\Components\TextInput::make('birth_place')
                                            ->label(Translation::getTranslation('railsky.labels.birth_place', 'Birth Place')),
                                        Forms\Components\Select::make('nationality_code')
                                            ->label(Translation::getTranslation('railsky.labels.nationality', 'Nationality'))
                                            ->options(\App\Models\Nationality::getForSelect())
                                            ->searchable()
                                            ->required()
                                            ->default(fn () => current_tenant()->default_nationality_code ?? 'DE'),
                                        Forms\Components\Select::make('gender')
                                            ->label(Translation::getTranslation('railsky.labels.gender', 'Gender'))
                                            ->options([
                                                'male' => Translation::getTranslation('railsky.options.gender.male', 'Male'),
                                                'female' => Translation::getTranslation('railsky.options.gender.female', 'Female'),
                                                'other' => Translation::getTranslation('railsky.options.gender.other', 'Other'),
                                            ])
                                            ->required(),
                                        \App\Filament\Forms\Components\PassportPhotoCrop::make('passport_photo')
                                            ->label(Translation::getTranslation('railsky.labels.passport_photo', 'Passport Photo'))
                                            ->directory('passport-photos')
                                            ->maxSize(5120)
                                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                                            ->columnSpanFull(),
                                    ])->columns(2),

                                Section::make(Translation::getTranslation('railsky.sections.contact_data', 'Contact Data'))
                                    ->schema([
                                        Forms\Components\TextInput::make('email')
                                            ->label(Translation::getTranslation('railsky.labels.email', 'Email'))
                                            ->email()
                                            ->required(),
                                        Forms\Components\TextInput::make('phone')
                                            ->label(Translation::getTranslation('railsky.labels.phone', 'Phone'))
                                            ->tel()
                                            ->required(),
                                        Forms\Components\TextInput::make('mobile')
                                            ->label(Translation::getTranslation('railsky.labels.mobile', 'Mobile'))
                                            ->tel(),
                                        Forms\Components\TextInput::make('emergency_contact')
                                            ->label(Translation::getTranslation('railsky.labels.emergency_contact', 'Emergency Contact')),
                                        Forms\Components\TextInput::make('emergency_phone')
                                            ->label(Translation::getTranslation('railsky.labels.emergency_phone', 'Emergency Phone'))
                                            ->tel(),
                                    ])->columns(2),

                                Section::make(Translation::getTranslation('railsky.sections.address', 'Address'))
                                    ->schema([
                                        Forms\Components\TextInput::make('street')
                                            ->label(Translation::getTranslation('railsky.labels.street', 'Street'))
                                            ->required(),
                                        Forms\Components\TextInput::make('house_number')
                                            ->label(Translation::getTranslation('railsky.labels.house_number', 'House Number'))
                                            ->required(),
                                        Forms\Components\TextInput::make('postal_code')
                                            ->label(Translation::getTranslation('railsky.labels.postal_code', 'Postal Code'))
                                            ->required(),
                                        Forms\Components\TextInput::make('city')
                                            ->label(Translation::getTranslation('railsky.labels.city', 'City'))
                                            ->required(),
                                        Forms\Components\TextInput::make('country')
                                            ->label(Translation::getTranslation('railsky.labels.country', 'Country'))
                                            ->default('Germany'),
                                    ])->columns(3),
                            ]),

                        Tabs\Tab::make(Translation::getTranslation('railsky.labels.employment', 'Employment'))
                            ->schema([
                                Section::make(Translation::getTranslation('railsky.sections.employment_data', 'Employment Data'))
                                    ->schema([
                                        Forms\Components\Select::make('operational_division_id')
                                            ->label(Translation::getTranslation('railsky.labels.operational_division', 'Operational Division'))
                                            ->relationship('operationalDivision', 'name')
                                            ->required(),
                                        Forms\Components\Select::make('deployment_location_id')
                                            ->label(Translation::getTranslation('railsky.labels.deployment_location', 'Deployment Location'))
                                            ->relationship('deploymentLocation', 'name')
                                            ->required(),
                                        Forms\Components\DatePicker::make('entry_date')
                                            ->label(Translation::getTranslation('railsky.labels.entry_date', 'Entry Date'))
                                            ->required(),
                                        Forms\Components\DatePicker::make('exit_date')
                                            ->label(Translation::getTranslation('railsky.labels.exit_date', 'Exit Date')),
                                        Forms\Components\Select::make('employment_type')
                                            ->label(Translation::getTranslation('railsky.labels.employment_type', 'Employment Type'))
                                            ->options([
                                                'full_time' => Translation::getTranslation('railsky.options.employment_type.full_time', 'Full Time'),
                                                'part_time' => Translation::getTranslation('railsky.options.employment_type.part_time', 'Part Time'),
                                                'mini_job' => Translation::getTranslation('railsky.options.employment_type.mini_job', 'Mini Job'),
                                                'working_student' => Translation::getTranslation('railsky.options.employment_type.working_student', 'Working Student'),
                                                'apprentice' => Translation::getTranslation('railsky.options.employment_type.apprentice', 'Apprentice'),
                                                'intern' => Translation::getTranslation('railsky.options.employment_type.intern', 'Intern'),
                                            ])
                                            ->required(),
                                        Forms\Components\Select::make('contract_type')
                                            ->label(Translation::getTranslation('railsky.labels.contract_type', 'Contract Type'))
                                            ->options([
                                                'permanent' => Translation::getTranslation('railsky.options.contract_type.permanent', 'Permanent'),
                                                'temporary' => Translation::getTranslation('railsky.options.contract_type.temporary', 'Temporary'),
                                                'freelance' => Translation::getTranslation('railsky.options.contract_type.freelance', 'Freelance'),
                                            ])
                                            ->required(),
                                        Forms\Components\DatePicker::make('contract_end_date')
                                            ->label(Translation::getTranslation('railsky.labels.contract_end_date', 'Contract End Date')),
                                        Forms\Components\TextInput::make('weekly_hours')
                                            ->label(Translation::getTranslation('railsky.labels.weekly_hours', 'Weekly Hours'))
                                            ->numeric()
                                            ->step(0.5)
                                            ->required(),
                                        Forms\Components\TextInput::make('vacation_days')
                                            ->label(Translation::getTranslation('railsky.labels.vacation_days', 'Vacation Days'))
                                            ->numeric()
                                            ->default(30),
                                        Forms\Components\TextInput::make('department')
                                            ->label(Translation::getTranslation('railsky.labels.department', 'Department')),
                                        Forms\Components\TextInput::make('position')
                                            ->label(Translation::getTranslation('railsky.labels.position', 'Position'))
                                            ->required(),
                                        Forms\Components\Select::make('supervisor_id')
                                            ->label(Translation::getTranslation('railsky.labels.supervisor', 'Supervisor'))
                                            ->relationship('supervisor', 'last_name')
                                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->first_name} {$record->last_name}"),
                                        Forms\Components\Select::make('status')
                                            ->label(Translation::getTranslation('railsky.labels.status', 'Status'))
                                            ->options([
                                                'active' => Translation::getTranslation('railsky.options.status.active', 'Active'),
                                                'inactive' => Translation::getTranslation('railsky.options.status.inactive', 'Inactive'),
                                                'suspended' => Translation::getTranslation('railsky.options.status.suspended', 'Suspended'),
                                                'terminated' => Translation::getTranslation('railsky.options.status.terminated', 'Terminated'),
                                            ])
                                            ->default('active')
                                            ->required(),
                                    ])->columns(2),
                            ]),

                        Tabs\Tab::make(Translation::getTranslation('railsky.labels.notes', 'Notes'))
                            ->schema([
                                Forms\Components\Textarea::make('notes')
                                    ->label(Translation::getTranslation('railsky.labels.notes', 'Notes'))
                                    ->rows(5),
                            ]),
                    ])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee_number')
                    ->label(Translation::getTranslation('railsky.labels.employee_number', 'Employee Number'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('first_name')
                    ->label(Translation::getTranslation('railsky.labels.first_name', 'First Name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('last_name')
                    ->label(Translation::getTranslation('railsky.labels.last_name', 'Last Name'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('position')
                    ->label(Translation::getTranslation('railsky.labels.position', 'Position'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('user.email')
                    ->label(Translation::getTranslation('railsky.labels.linked_user', 'Linked User'))
                    ->searchable()
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('department')
                    ->label(Translation::getTranslation('railsky.labels.department', 'Department'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('operationalDivision.name')
                    ->label(Translation::getTranslation('railsky.labels.operational_division', 'Operational Division'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('deploymentLocation.name')
                    ->label(Translation::getTranslation('railsky.labels.deployment_location', 'Deployment Location'))
                    ->sortable(),
                Tables\Columns\BadgeColumn::make('status')
                    ->label(Translation::getTranslation('railsky.labels.status', 'Status'))
                    ->colors([
                        'success' => 'active',
                        'warning' => 'inactive',
                        'danger' => ['suspended', 'terminated'],
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => Translation::getTranslation('railsky.options.status.active', 'Active'),
                        'inactive' => Translation::getTranslation('railsky.options.status.inactive', 'Inactive'),
                        'suspended' => Translation::getTranslation('railsky.options.status.suspended', 'Suspended'),
                        'terminated' => Translation::getTranslation('railsky.options.status.terminated', 'Terminated'),
                        default => $state,
                    }),
                Tables\Columns\TextColumn::make('entry_date')
                    ->label(Translation::getTranslation('railsky.labels.entry_date', 'Entry Date'))
                    ->date()
                    ->sortable(),
            ])
            ->actionsPosition(\Filament\Tables\Enums\RecordActionsPosition::BeforeColumns)
            ->filters([
                Tables\Filters\Filter::make('last_name')
                    ->form([
                        Forms\Components\TextInput::make('last_name')
                            ->label(Translation::getTranslation('railsky.labels.last_name', 'Last Name'))
                            ->placeholder(Translation::getTranslation('railsky.placeholders.search_by_surname', 'Search by surname')),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['last_name'],
                            fn (Builder $query, $value): Builder => $query->where('last_name', 'ILIKE', "%{$value}%")
                        );
                    }),
                Tables\Filters\SelectFilter::make('status')
                    ->label(Translation::getTranslation('railsky.labels.status', 'Status'))
                    ->options([
                        'active' => Translation::getTranslation('railsky.options.status.active', 'Active'),
                        'inactive' => Translation::getTranslation('railsky.options.status.inactive', 'Inactive'),
                        'suspended' => Translation::getTranslation('railsky.options.status.suspended', 'Suspended'),
                        'terminated' => Translation::getTranslation('railsky.options.status.terminated', 'Terminated'),
                    ]),
                Tables\Filters\SelectFilter::make('operational_division_id')
                    ->label(Translation::getTranslation('railsky.labels.operational_division', 'Operational Division'))
                    ->relationship('operationalDivision', 'name'),
                Tables\Filters\SelectFilter::make('deployment_location_id')
                    ->label(Translation::getTranslation('railsky.labels.deployment_location', 'Deployment Location'))
                    ->relationship('deploymentLocation', 'name'),
                Tables\Filters\Filter::make('entry_date')
                    ->form([
                        Forms\Components\DatePicker::make('entry_from')
                            ->label(Translation::getTranslation('railsky.labels.entry_from', 'Entry From')),
                        Forms\Components\DatePicker::make('entry_until')
                            ->label(Translation::getTranslation('railsky.labels.entry_until', 'Entry Until')),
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
            ->actions([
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
        $query = parent::getEloquentQuery();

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

            if (! empty($filters['status'])) {
                $query->where('status', $filters['status']);
                \Log::info('Applied status filter: '.$filters['status']);
            }
        } else {
            \Log::info('No employee search filters found in session');
        }

        return $query;
    }
}
