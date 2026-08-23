<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SuspensionReasonResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\SuspensionReason;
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

class SuspensionReasonResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $model = SuspensionReason::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 13;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.suspension_reason.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.suspension_reason.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.suspension_reason.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.suspension_reason_details'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->label(t('railsky.labels.name_english'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label(t('railsky.labels.name_german'))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('code')
                            ->label(t('railsky.labels.code'))
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Textarea::make('description')
                            ->label(t('railsky.fields.description'))
                            ->rows(3),
                        Forms\Components\Textarea::make('description_de')
                            ->label(t('railsky.labels.description_german'))
                            ->rows(3),
                        Forms\Components\Select::make('category')
                            ->label(t('railsky.labels.category'))
                            ->options(SuspensionReason::CATEGORIES)
                            ->required(),
                        Forms\Components\Select::make('severity_level')
                            ->label(t('railsky.labels.severity_level'))
                            ->options(SuspensionReason::SEVERITY_LEVELS)
                            ->required(),
                        Forms\Components\Toggle::make('is_active')
                            ->label(t('railsky.fields.active'))
                            ->default(true),
                    ])->columns(2),

                Section::make(__('railsky.sections.duration_review'))
                    ->schema([
                        Forms\Components\TextInput::make('default_duration_days')
                            ->label(t('railsky.labels.default_duration_days'))
                            ->numeric()
                            ->minValue(1),
                        Forms\Components\TextInput::make('max_duration_days')
                            ->label(t('railsky.labels.max_duration_days'))
                            ->numeric()
                            ->minValue(1),
                        Forms\Components\Toggle::make('requires_review')
                            ->label(t('railsky.labels.requires_review'))
                            ->reactive(),
                        Forms\Components\TextInput::make('automatic_review_interval_days')
                            ->label(t('railsky.labels.automatic_review_interval_days'))
                            ->numeric()
                            ->visible(fn (callable $get) => $get('requires_review')),
                    ])->columns(2),

                Section::make(__('railsky.sections.appeal_options'))
                    ->schema([
                        Forms\Components\Toggle::make('appeal_allowed')
                            ->label(t('railsky.labels.appeal_allowed'))
                            ->reactive(),
                        Forms\Components\TextInput::make('appeal_period_days')
                            ->label(t('railsky.labels.appeal_period_days'))
                            ->numeric()
                            ->visible(fn (callable $get) => $get('appeal_allowed')),
                        Forms\Components\TextInput::make('escalation_authority')
                            ->label(t('railsky.labels.escalation_authority'))
                            ->maxLength(255),
                    ])->columns(3),

                Section::make(__('railsky.sections.templates'))
                    ->schema([
                        Forms\Components\Textarea::make('template_action_plan')
                            ->label(t('railsky.labels.template_action_plan'))
                            ->rows(4),
                        Forms\Components\Textarea::make('template_conditions')
                            ->label(t('railsky.labels.template_conditions'))
                            ->rows(4),
                    ])->columns(1),

                Section::make(__('railsky.sections.configuration'))
                    ->schema([
                        Forms\Components\TextInput::make('sort_order')
                            ->label(t('railsky.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                    ])->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('display_name')
                    ->label(t('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),
                Tables\Columns\TextColumn::make('code')
                    ->label(t('railsky.labels.code'))
                    ->searchable(),
                Tables\Columns\SelectColumn::make('category')
                    ->label(t('railsky.labels.category'))
                    ->options(SuspensionReason::CATEGORIES),
                Tables\Columns\BadgeColumn::make('severity_level')
                    ->label(t('railsky.labels.severity_level'))
                    ->colors([
                        'success' => 'low',
                        'warning' => 'medium',
                        'danger' => ['high', 'critical'],
                    ]),
                Tables\Columns\TextColumn::make('default_duration_days')
                    ->label(t('railsky.labels.default_duration_short'))
                    ->suffix(' '.__('railsky.labels.days')),
                Tables\Columns\IconColumn::make('requires_review')
                    ->label(t('railsky.labels.review'))
                    ->boolean(),
                Tables\Columns\IconColumn::make('appeal_allowed')
                    ->label(t('railsky.labels.appeal'))
                    ->boolean(),
                Tables\Columns\BooleanColumn::make('is_active')
                    ->label(t('railsky.fields.active')),
                Tables\Columns\TextColumn::make('employee_suspensions_count')
                    ->label(t('railsky.labels.usages'))
                    ->counts('employeeSuspensions'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label(t('railsky.labels.category'))
                    ->options(SuspensionReason::CATEGORIES),
                Tables\Filters\SelectFilter::make('severity_level')
                    ->label(t('railsky.labels.severity_level'))
                    ->options(SuspensionReason::SEVERITY_LEVELS),
                Tables\Filters\SelectFilter::make('is_active')
                    ->label(t('railsky.fields.status'))
                    ->options([
                        '1' => __('railsky.options.status.active'),
                        '0' => __('railsky.options.status.inactive'),
                    ]),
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
            ->defaultSort('sort_order');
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
            'index' => Pages\ListSuspensionReasons::route('/'),
            'create' => Pages\CreateSuspensionReason::route('/create'),
            'view' => Pages\ViewSuspensionReason::route('/{record}'),
            'edit' => Pages\EditSuspensionReason::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery();
    }
}
