<?php

namespace App\Filament\Admin\Resources\InfInspectionCycleResource\Pages;

use App\Filament\Admin\Resources\InfInspectionCycleResource;
use App\Models\Translation;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ManageInspectionEvents extends ManageRelatedRecords
{
    protected static string $resource = InfInspectionCycleResource::class;

    protected static string $relationship = 'events';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    public static function getNavigationLabel(): string
    {
        return __('railsky.inspection.resources.event.plural_label');
    }

    public function getTitle(): string
    {
        return __('railsky.inspection.resources.event.plural_label');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('timeline')
                ->label(__('railsky.inspection.timeline.heading'))
                ->icon('heroicon-o-chart-bar')
                ->url(fn (): string => static::getResource()::getUrl('timeline', ['record' => $this->record->id])),
            Actions\Action::make('back')
                ->label(__('railsky.actions.back'))
                ->icon('heroicon-o-arrow-left')
                ->url(fn (): string => static::getResource()::getUrl('edit', ['record' => $this->record->id])),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.inspection.sections.event_details'))
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label(__('railsky.labels.code'))
                            ->required()
                            ->maxLength(100)
                            ->alphaDash(),
                        Forms\Components\TextInput::make('name')
                            ->label(__('railsky.fields.name'))
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label('Name (Deutsch)')
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label(__('railsky.fields.description'))
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('description_de')
                            ->label('Beschreibung (Deutsch)')
                            ->rows(2)
                            ->columnSpanFull(),
                        Forms\Components\Toggle::make('is_mandatory')
                            ->label(__('railsky.inspection.labels.is_mandatory'))
                            ->default(true),
                        Forms\Components\TextInput::make('duration_minutes')
                            ->label(__('railsky.inspection.labels.duration_minutes'))
                            ->numeric()
                            ->minValue(0),
                        Forms\Components\TextInput::make('window_start_month')
                            ->label(__('railsky.inspection.labels.window_start_month'))
                            ->helperText(t('railsky.inspection.help.window_start_month'))
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->default(0),
                        Forms\Components\TextInput::make('window_end_month')
                            ->label(__('railsky.inspection.labels.window_end_month'))
                            ->helperText(t('railsky.inspection.help.window_end_month'))
                            ->numeric()
                            ->required()
                            ->minValue(1)
                            ->default(12)
                            ->gt('window_start_month'),
                        Forms\Components\TextInput::make('sort_order')
                            ->label(__('railsky.inspection.labels.sort_order'))
                            ->numeric()
                            ->default(0),
                    ])->columns(2),

                Section::make(__('railsky.inspection.sections.evaluation'))
                    ->schema([
                        Forms\Components\Repeater::make('evaluation_criteria')
                            ->label(__('railsky.inspection.labels.evaluation_criteria'))
                            ->schema([
                                Forms\Components\Hidden::make('order')
                                    ->default(0),
                                Forms\Components\TextInput::make('name')
                                    ->label(Translation::getTranslation('railsky.labels.criterion_name', 'Kriteriumsname'))
                                    ->required(),
                                Forms\Components\TextInput::make('code')
                                    ->label(Translation::getTranslation('railsky.labels.code', 'Code'))
                                    ->required()
                                    ->alphaDash(),
                                Forms\Components\Toggle::make('required')
                                    ->label(Translation::getTranslation('railsky.labels.required', 'Zwingend erforderlich'))
                                    ->default(true),
                                Forms\Components\Select::make('type')
                                    ->label(Translation::getTranslation('railsky.labels.criterion_type', 'Kriteriumstyp'))
                                    ->options([
                                        'score' => Translation::getTranslation('railsky.criterion_types.score', 'Numerische Bewertung'),
                                        'likert' => Translation::getTranslation('railsky.criterion_types.likert', 'Likert-Skala'),
                                        'timestamp' => Translation::getTranslation('railsky.criterion_types.timestamp', 'Zeitstempel'),
                                        'checkbox' => Translation::getTranslation('railsky.criterion_types.checkbox', 'Checkbox (Ja/Nein)'),
                                        'checkbox_group' => Translation::getTranslation('railsky.criterion_types.checkbox_group', 'Checkbox-Gruppe'),
                                        'select' => Translation::getTranslation('railsky.criterion_types.select', 'Auswahl (Dropdown)'),
                                        'radio_group' => Translation::getTranslation('railsky.criterion_types.radio_group', 'Radio-Gruppe'),
                                        'text' => Translation::getTranslation('railsky.criterion_types.text', 'Freitext'),
                                        'select_with_note' => Translation::getTranslation('railsky.criterion_types.select_with_note', 'Auswahl mit Bemerkung'),
                                        'signature' => Translation::getTranslation('railsky.criterion_types.signature', 'Unterschrift'),
                                    ])
                                    ->default('score')
                                    ->required()
                                    ->reactive(),
                                Forms\Components\TextInput::make('max_score')
                                    ->label(Translation::getTranslation('railsky.labels.max_score', 'Max. Punkte'))
                                    ->numeric()
                                    ->default(10)
                                    ->visible(fn ($get) => $get('type') === 'score'),
                                Forms\Components\Select::make('likert_scale')
                                    ->label(Translation::getTranslation('railsky.labels.likert_scale_type', 'Likert-Skala-Typ'))
                                    ->options([
                                        '5' => Translation::getTranslation('railsky.likert_scale_types.5', '5-Punkte-Skala'),
                                        '7' => Translation::getTranslation('railsky.likert_scale_types.7', '7-Punkte-Skala'),
                                        'satisfaction_5' => Translation::getTranslation('railsky.likert_scale_types.satisfaction_5', '5-Punkte-Zufriedenheit'),
                                        'frequency_5' => Translation::getTranslation('railsky.likert_scale_types.frequency_5', '5-Punkte-Häufigkeit'),
                                        'quality_5' => Translation::getTranslation('railsky.likert_scale_types.quality_5', '5-Punkte-Qualität'),
                                    ])
                                    ->default('5')
                                    ->visible(fn ($get) => $get('type') === 'likert'),
                                Forms\Components\TagsInput::make('options')
                                    ->label(Translation::getTranslation('railsky.labels.options', 'Optionen'))
                                    ->visible(fn ($get) => in_array($get('type'), ['checkbox_group', 'select', 'radio_group', 'select_with_note'])),
                                Forms\Components\Textarea::make('description')
                                    ->label(Translation::getTranslation('railsky.labels.description', 'Beschreibung/Anweisungen'))
                                    ->rows(2),
                            ])
                            ->columns(2)
                            ->collapsible()
                            ->reorderable()
                            ->addActionLabel(Translation::getTranslation('railsky.actions.add_criterion', 'Kriterium hinzufügen'))
                            ->defaultItems(0)
                            ->columnSpanFull(),
                    ]),

                Section::make(__('railsky.inspection.labels.instructions'))
                    ->schema([
                        Forms\Components\Textarea::make('instructions')
                            ->label(__('railsky.inspection.labels.instructions'))
                            ->rows(4)
                            ->columnSpanFull(),
                        Forms\Components\TagsInput::make('required_documentation')
                            ->label(__('railsky.inspection.labels.required_documentation'))
                            ->columnSpanFull(),
                    ])
                    ->collapsed(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),
                Tables\Columns\TextColumn::make('display_name')
                    ->label(__('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),
                Tables\Columns\TextColumn::make('code')
                    ->label(__('railsky.labels.code')),
                Tables\Columns\IconColumn::make('is_mandatory')
                    ->label(__('railsky.inspection.labels.is_mandatory'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('evaluation_criteria')
                    ->label(__('railsky.inspection.labels.evaluation_criteria'))
                    ->formatStateUsing(fn ($state) => $state ? count($state).' '.Translation::getTranslation('railsky.labels.criteria', 'Kriterien') : '0')
                    ->badge(),
                Tables\Columns\TextColumn::make('window_display')
                    ->label(__('railsky.inspection.labels.time_window'))
                    ->getStateUsing(fn ($record) => __('railsky.inspection.labels.month_abbr')." {$record->window_start_month}–{$record->window_end_month}")
                    ->sortable('window_start_month'),
                Tables\Columns\TextColumn::make('duration_minutes')
                    ->label(__('railsky.inspection.labels.duration_minutes'))
                    ->suffix(' min')
                    ->placeholder('—'),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->headerActions([
                Actions\CreateAction::make(),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
