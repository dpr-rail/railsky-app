<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfDefectResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfDefect;
use App\Models\InfDefectSeverityType;
use App\Models\InfElement;
use App\Models\InfInspectionExecution;
use App\Models\InfLine;
use App\Models\User;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class InfDefectResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?string $model = InfDefect::class;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_inspection_management';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?int $navigationSort = 12;

    public static function getNavigationLabel(): string
    {
        return __('railsky.inspection.resources.defect.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.inspection.resources.defect.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.inspection.resources.defect.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.infrastructure.navigation.inspection_management');
    }

    /**
     * Filter defects by active line.
     */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['element', 'line', 'reportedBy', 'assignedTo']);

        $lineAccessService = app(InfLineAccessService::class);
        $activeLine = $lineAccessService->getActiveLine();

        if ($activeLine) {
            $query->where('line_id', $activeLine->id);
        } else {
            $accessibleLineIds = $lineAccessService->getAccessibleLines()->pluck('id');
            $query->whereIn('line_id', $accessibleLineIds);
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        $lineAccessService = app(InfLineAccessService::class);
        $activeLine = $lineAccessService->getActiveLine();

        return $schema
            ->schema([
                Section::make(__('railsky.inspection.sections.defect_details'))
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->maxLength(100),
                        Forms\Components\TextInput::make('title')
                            ->label(__('railsky.fields.title'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.fields.description'))
                            ->rows(3)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('severity')
                            ->label(__('railsky.inspection.labels.severity'))
                            ->options(fn () => InfDefectSeverityType::toSelectOptions())
                            ->required()
                            ->default(fn () => InfDefectSeverityType::active()->first()?->code),
                        Forms\Components\Select::make('status')
                            ->label(__('railsky.fields.status'))
                            ->options([
                                InfDefect::STATUS_OPEN => __('railsky.inspection.options.defect_status.open'),
                                InfDefect::STATUS_IN_PROGRESS => __('railsky.inspection.options.defect_status.in_progress'),
                                InfDefect::STATUS_RESOLVED => __('railsky.inspection.options.defect_status.resolved'),
                                InfDefect::STATUS_VERIFIED => __('railsky.inspection.options.defect_status.verified'),
                            ])
                            ->required()
                            ->default(InfDefect::STATUS_OPEN),
                    ])->columns(2),

                Section::make(__('railsky.inspection.sections.location'))
                    ->schema([
                        Forms\Components\Select::make('line_id')
                            ->label(__('railsky.infrastructure.labels.line'))
                            ->options(
                                InfLine::active()->orderBy('code')->get()
                                    ->mapWithKeys(fn ($l) => [$l->id => $l->display_name])
                            )
                            ->required()
                            ->default($activeLine?->id)
                            ->searchable()
                            ->reactive(),
                        Forms\Components\Select::make('element_id')
                            ->label(__('railsky.infrastructure.labels.element'))
                            ->options(fn ($get) => $get('line_id')
                                ? InfElement::onLine($get('line_id'))->orderBy('code')
                                    ->get()->mapWithKeys(fn ($e) => [$e->id => $e->display_name])
                                : [])
                            ->searchable()
                            ->nullable()
                            ->reactive(),
                        Forms\Components\TextInput::make('km_location')
                            ->label(__('railsky.inspection.labels.km_location'))
                            ->numeric()
                            ->step(0.001)
                            ->helperText('Nur für element-unabhängige Mängel – bei Element- oder Prüfungsbezug entfällt die km-Angabe.')
                            ->hidden(fn ($get) => (bool) $get('element_id') || (bool) $get('inspection_execution_id')),
                        Forms\Components\TextInput::make('latitude')
                            ->label('Latitude')
                            ->numeric()
                            ->step(0.0000001)
                            ->hidden(fn ($get) => (bool) $get('element_id') || (bool) $get('inspection_execution_id')),
                        Forms\Components\TextInput::make('longitude')
                            ->label('Longitude')
                            ->numeric()
                            ->step(0.0000001)
                            ->hidden(fn ($get) => (bool) $get('element_id') || (bool) $get('inspection_execution_id')),
                    ])->columns(2),

                Section::make(__('railsky.inspection.sections.assignment'))
                    ->schema([
                        Forms\Components\Select::make('assigned_to_id')
                            ->label(__('railsky.inspection.labels.assigned_to'))
                            ->options(User::orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->nullable(),
                        Forms\Components\DatePicker::make('due_date')
                            ->label(__('railsky.inspection.labels.due_date')),
                        Forms\Components\Select::make('inspection_execution_id')
                            ->label(__('railsky.inspection.resources.execution.label'))
                            ->options(
                                InfInspectionExecution::completed()
                                    ->with('element', 'inspectionEvent')
                                    ->get()
                                    ->mapWithKeys(fn ($e) => [
                                        $e->id => ($e->element->display_name ?? '?').
                                            ' - '.($e->inspectionEvent->name ?? '?').
                                            ' ('.($e->executed_at?->format('d.m.Y') ?? '?').')',
                                    ])
                            )
                            ->searchable()
                            ->nullable()
                            ->reactive(),
                    ])->columns(2),

                Section::make(__('railsky.inspection.labels.photos'))
                    ->schema([
                        Forms\Components\FileUpload::make('photos')
                            ->label(__('railsky.inspection.labels.photos'))
                            ->multiple()
                            ->image()
                            ->directory('defect-photos')
                            ->columnSpanFull(),
                    ])
                    ->collapsed(),

                Section::make(__('railsky.inspection.sections.resolution'))
                    ->schema([
                        Forms\Components\DateTimePicker::make('resolved_at')
                            ->label(__('railsky.inspection.labels.resolved_at')),
                        Forms\Components\Select::make('resolved_by_id')
                            ->label(__('railsky.fields.resolved_by'))
                            ->options(User::orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->nullable(),
                    ])->columns(2)
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code'))
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('railsky.fields.title'))
                    ->searchable()
                    ->sortable()
                    ->limit(50),
                Tables\Columns\TextColumn::make('severity')
                    ->label(__('railsky.inspection.labels.severity'))
                    ->badge()
                    ->color(function (string $state): string {
                        static $colors = null;
                        $colors ??= InfDefectSeverityType::pluck('color', 'code')->toArray();

                        return $colors[$state] ?? 'gray';
                    })
                    ->formatStateUsing(function (string $state): string {
                        static $labels = null;
                        $labels ??= InfDefectSeverityType::pluck('label', 'code')->toArray();

                        return $labels[$state] ?? $state;
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('railsky.fields.status'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        InfDefect::STATUS_OPEN => 'danger',
                        InfDefect::STATUS_IN_PROGRESS => 'warning',
                        InfDefect::STATUS_RESOLVED => 'success',
                        InfDefect::STATUS_VERIFIED => 'primary',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => __("railsky.inspection.options.defect_status.{$state}")),
                Tables\Columns\TextColumn::make('element.display_name')
                    ->label(__('railsky.infrastructure.labels.element'))
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('km_location')
                    ->label(__('railsky.inspection.labels.km_location'))
                    ->suffix(' km')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('assignedTo.name')
                    ->label(__('railsky.inspection.labels.assigned_to'))
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('due_date')
                    ->label(__('railsky.inspection.labels.due_date'))
                    ->date('d.m.Y')
                    ->sortable()
                    ->color(fn ($record) => ($record->due_date && $record->due_date->isPast()
                        && in_array($record->status, [InfDefect::STATUS_OPEN, InfDefect::STATUS_IN_PROGRESS]))
                        ? 'danger' : null)
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('railsky.fields.created_at'))
                    ->dateTime('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('severity')
                    ->label(__('railsky.inspection.labels.severity'))
                    ->options(fn () => InfDefectSeverityType::toSelectOptions()),
                Tables\Filters\SelectFilter::make('status')
                    ->label(__('railsky.fields.status'))
                    ->options([
                        InfDefect::STATUS_OPEN => __('railsky.inspection.options.defect_status.open'),
                        InfDefect::STATUS_IN_PROGRESS => __('railsky.inspection.options.defect_status.in_progress'),
                        InfDefect::STATUS_RESOLVED => __('railsky.inspection.options.defect_status.resolved'),
                        InfDefect::STATUS_VERIFIED => __('railsky.inspection.options.defect_status.verified'),
                    ]),
                Tables\Filters\Filter::make('overdue')
                    ->label(__('railsky.inspection.labels.overdue'))
                    ->query(fn (Builder $query) => $query->overdue())
                    ->toggle(),
                Tables\Filters\SelectFilter::make('inspection_execution_id')
                    ->label(__('railsky.inspection.resources.execution.label'))
                    ->relationship('inspectionExecution', 'id')
                    ->getOptionLabelFromRecordUsing(fn ($record) => '#'.$record->id.' – '.($record->element?->display_name ?? '—').' / '.($record->inspectionEvent?->name ?? '—'))
                    ->searchable()
                    ->placeholder(__('railsky.labels.all')),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\Action::make('resolve')
                    ->label(__('railsky.inspection.options.defect_status.resolved'))
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => in_array($record->status, [InfDefect::STATUS_OPEN, InfDefect::STATUS_IN_PROGRESS]))
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $record->update([
                            'status' => InfDefect::STATUS_RESOLVED,
                            'resolved_at' => now(),
                            'resolved_by_id' => auth()->id(),
                        ]);
                        Notification::make()->success()->title(__('railsky.inspection.options.defect_status.resolved'))->send();
                    }),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfDefects::route('/'),
            'create' => Pages\CreateInfDefect::route('/create'),
            'edit' => Pages\EditInfDefect::route('/{record}/edit'),
        ];
    }
}
