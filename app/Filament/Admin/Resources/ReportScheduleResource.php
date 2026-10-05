<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ReportScheduleResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\ReportSchedule;
use App\Models\SavedReport;
use App\Models\User;
use App\Reporting\ScheduledReportService;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Role;

/**
 * Schedules for e-mailing saved reports. Part of the Reports module: Report-Builder (Modul `report_builder`).
 * Owners manage their own schedules, tenant admins all of them.
 */
class ReportScheduleResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $model = ReportSchedule::class;

    protected static ?string $requiredModule = 'report_builder';

    protected static ?string $requiredFeature = null;

    /** Sidebar entry only while the "Reports" module is selected in the top bar. */
    protected static ?string $navigationModule = 'reports';

    protected static ?int $navigationSort = 81;

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-clock';
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.report_schedules.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.reports');
    }

    public static function getModelLabel(): string
    {
        return __('railsky.report_schedules.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('railsky.report_schedules.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('railsky.report_schedules.label'))->schema([
                Forms\Components\Select::make('saved_report_id')
                    ->label(__('railsky.report_schedules.fields.report'))
                    ->options(fn () => SavedReport::query()->visibleTo(auth()->user())->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->required(),

                Forms\Components\Select::make('frequency')
                    ->label(__('railsky.report_schedules.fields.frequency'))
                    ->options(collect(ReportSchedule::FREQUENCIES)->mapWithKeys(fn ($f) => [$f => __("railsky.report_schedules.frequencies.{$f}")])->all())
                    ->default('weekly')
                    ->live()
                    ->required(),

                Forms\Components\Select::make('weekday')
                    ->label(__('railsky.report_schedules.fields.weekday'))
                    ->options(collect(range(1, 7))->mapWithKeys(fn ($d) => [$d => __("railsky.report_schedules.weekdays.{$d}")])->all())
                    ->visible(fn (Get $get) => $get('frequency') === 'weekly')
                    ->required(fn (Get $get) => $get('frequency') === 'weekly')
                    ->validationMessages(['required' => __('railsky.report_schedules.validation.weekday_required')]),

                Forms\Components\Select::make('day_of_month')
                    ->label(__('railsky.report_schedules.fields.day_of_month'))
                    ->helperText(__('railsky.report_schedules.help.day_of_month'))
                    ->options(collect(range(1, 28))->mapWithKeys(fn ($d) => [$d => (string) $d])->all())
                    ->visible(fn (Get $get) => $get('frequency') === 'monthly')
                    ->required(fn (Get $get) => $get('frequency') === 'monthly')
                    ->validationMessages(['required' => __('railsky.report_schedules.validation.day_required')]),

                Forms\Components\TimePicker::make('time_of_day')
                    ->label(__('railsky.report_schedules.fields.time'))
                    ->helperText(__('railsky.report_schedules.help.time'))
                    ->seconds(false)
                    ->format('H:i')
                    ->default('08:00')
                    ->required(),

                Forms\Components\Select::make('format')
                    ->label(__('railsky.report_schedules.fields.format'))
                    ->options(collect(ReportSchedule::FORMATS)->mapWithKeys(fn ($f) => [$f => __("railsky.report_schedules.formats.{$f}")])->all())
                    ->default('pdf')
                    ->required(),
            ])->columns(2),

            Section::make(__('railsky.report_schedules.fields.recipients'))
                ->description(__('railsky.report_schedules.help.recipients'))
                ->schema([
                    Forms\Components\Select::make('recipient_user_ids')
                        ->label(__('railsky.report_schedules.fields.recipient_users'))
                        ->multiple()
                        ->searchable()
                        ->getSearchResultsUsing(fn (string $search) => User::query()->where('is_active', true)->whereNotNull('email')
                            ->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))
                            ->orderBy('name')->limit(50)->get()->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->email})"])->all())
                        ->getOptionLabelsUsing(fn (array $values) => User::query()->whereIn('id', $values)->get()->mapWithKeys(fn (User $u) => [$u->id => "{$u->name} ({$u->email})"])->all())
                        ->required(fn (Get $get) => blank($get('recipient_roles')))
                        ->validationMessages(['required' => __('railsky.report_schedules.validation.recipients_required')]),

                    Forms\Components\Select::make('recipient_roles')
                        ->label(__('railsky.report_schedules.fields.recipient_roles'))
                        ->helperText(__('railsky.report_schedules.help.roles'))
                        ->multiple()
                        ->options(fn () => Role::query()->orderBy('name')->pluck('name', 'name')->all())
                        ->required(fn (Get $get) => blank($get('recipient_user_ids')))
                        ->validationMessages(['required' => __('railsky.report_schedules.validation.recipients_required')]),
                ])->columns(2),

            Forms\Components\Toggle::make('is_active')
                ->label(__('railsky.report_schedules.fields.active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('report.name')
                    ->label(__('railsky.report_schedules.fields.report'))
                    ->searchable()
                    ->description(fn (ReportSchedule $r) => $r->describe()),

                Tables\Columns\TextColumn::make('format')
                    ->label(__('railsky.report_schedules.fields.format'))
                    ->badge()
                    ->formatStateUsing(fn (string $state) => __("railsky.report_schedules.formats.{$state}")),

                Tables\Columns\TextColumn::make('recipients_count')
                    ->label(__('railsky.report_schedules.fields.recipients'))
                    ->state(fn (ReportSchedule $r) => $r->recipients()->count()),

                Tables\Columns\TextColumn::make('last_run_at')
                    ->label(__('railsky.report_schedules.fields.last_run'))
                    ->dateTime()
                    ->placeholder('–')
                    ->description(fn (ReportSchedule $r) => $r->last_status ? __("railsky.report_schedules.status.{$r->last_status}") : null)
                    ->tooltip(fn (ReportSchedule $r) => $r->last_message),

                Tables\Columns\TextColumn::make('next_run_at')
                    ->label(__('railsky.report_schedules.fields.next_run'))
                    ->dateTime()
                    ->placeholder('–')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.report_schedules.fields.active'))
                    ->boolean(),

                Tables\Columns\TextColumn::make('owner.name')
                    ->label(__('railsky.report_schedules.fields.owner'))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Actions\Action::make('send_me')
                    ->label(__('railsky.report_schedules.actions.send_me'))
                    ->icon('heroicon-o-paper-airplane')
                    ->tooltip(__('railsky.report_schedules.actions.send_me_description'))
                    ->requiresConfirmation()
                    ->modalDescription(__('railsky.report_schedules.actions.send_me_description'))
                    ->action(function (ReportSchedule $record) {
                        $result = app(ScheduledReportService::class)->send($record, auth()->user());

                        $notification = Notification::make();
                        $result['sent'] > 0
                            ? $notification->title(__('railsky.report_schedules.notifications.sent'))->success()
                            : $notification->title(__('railsky.report_schedules.notifications.nothing', ['message' => $result['message']]))->warning();
                        $notification->send();
                    }),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([Actions\DeleteBulkAction::make()]),
            ])
            ->defaultSort('next_run_at');
    }

    /** Owners see their own schedules, tenant admins all of them. */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['report', 'owner']);
        $user = auth()->user();

        return $user && $user->hasRole('tenant_admin') ? $query : $query->where('user_id', $user?->id ?? 0);
    }

    public static function canEdit(Model $record): bool
    {
        return static::hasRequiredModuleAccess() && static::hasModulePermission('update') && static::isOwnerOrAdmin($record);
    }

    public static function canDelete(Model $record): bool
    {
        return static::hasRequiredModuleAccess() && static::hasModulePermission('delete') && static::isOwnerOrAdmin($record);
    }

    private static function isOwnerOrAdmin(Model $record): bool
    {
        $user = auth()->user();

        return $user && ($record->user_id === $user->id || $user->hasRole('tenant_admin'));
    }

    /** Fields that do not belong to the chosen frequency are cleared, so stale values never linger. */
    public static function normalize(array $data): array
    {
        $data['weekday'] = ($data['frequency'] ?? null) === 'weekly' ? ($data['weekday'] ?? 1) : null;
        $data['day_of_month'] = ($data['frequency'] ?? null) === 'monthly' ? ($data['day_of_month'] ?? 1) : null;
        $data['recipient_user_ids'] = array_values(array_map('intval', $data['recipient_user_ids'] ?? []));
        $data['recipient_roles'] = array_values($data['recipient_roles'] ?? []);

        return $data;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReportSchedules::route('/'),
            'create' => Pages\CreateReportSchedule::route('/create'),
            'edit' => Pages\EditReportSchedule::route('/{record}/edit'),
        ];
    }
}
