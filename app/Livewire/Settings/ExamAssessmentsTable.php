<?php

namespace App\Livewire\Settings;

use App\Models\ExamAssessmentForm;
use App\Models\ExamType;
use Filament\Actions;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ExamAssessmentsTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Bewertungsformulare';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(ExamAssessmentForm::query())
            ->modelLabel('Bewertungsformular')
            ->pluralModelLabel('Bewertungsformulare')
            ->columns([
                TextColumn::make('name')->label('Name')->searchable()->sortable(),
                TextColumn::make('examType.name')->label('Prüfungstyp')->sortable(),
                IconColumn::make('is_active')->label('Aktiv')->boolean(),
            ])
            ->headerActions([
                Actions\CreateAction::make()
                    ->model(ExamAssessmentForm::class)
                    ->form($this->getFormSchema()),
            ])
            ->recordActions([
                Actions\EditAction::make()->form($this->getFormSchema()),
                Actions\DeleteAction::make(),
            ])
            ->defaultSort('name');
    }

    protected function getFormSchema(): array
    {
        return [
            Select::make('exam_type_id')
                ->label('Prüfungstyp')
                ->options(ExamType::pluck('name', 'id'))
                ->searchable()
                ->required(),
            TextInput::make('name')->label('Name')->required()->maxLength(255),
            TextInput::make('description')->label('Beschreibung')->maxLength(500),
            Toggle::make('requires_all_examiners_approval')->label('Alle Prüfer müssen bestätigen'),
            Toggle::make('requires_manager_approval')->label('Manager-Bestätigung erforderlich'),
            Toggle::make('is_active')->label('Aktiv')->default(true),
            Repeater::make('schema')
                ->label('Bewertungsfelder')
                ->helperText('Je Feld kann festgelegt werden, welche Eingabe als "nicht bestanden" gilt.')
                ->schema([
                    TextInput::make('field_name')
                        ->label('Feldschlüssel')
                        ->required()
                        ->helperText('Eindeutiger Schlüssel, z. B. "bremsprobe"'),
                    Toggle::make('has_passing_criterion')
                        ->label('Bestehenskriterium festlegen')
                        ->live()
                        ->default(false),
                    Select::make('passing_criterion_type')
                        ->label('Kriteriumstyp')
                        ->options([
                            'minimum_value' => 'Mindestwert',
                            'maximum_value' => 'Höchstwert',
                            'must_be_true' => 'Muss zutreffen',
                            'must_be_false' => 'Darf nicht zutreffen',
                            'specific_options' => 'Bestimmte Werte',
                        ])
                        ->visible(fn (Get $get) => $get('has_passing_criterion')),
                    TextInput::make('passing_threshold')
                        ->label('Schwellenwert')
                        ->numeric()
                        ->visible(fn (Get $get) => $get('has_passing_criterion') && in_array($get('passing_criterion_type'), ['minimum_value', 'maximum_value'])),
                    Textarea::make('passing_options')
                        ->label('Bestehende Werte (eine pro Zeile)')
                        ->rows(2)
                        ->visible(fn (Get $get) => $get('has_passing_criterion') && $get('passing_criterion_type') === 'specific_options'),
                ])
                ->columns(2)
                ->defaultItems(0)
                ->collapsible()
                ->itemLabel(fn (array $state) => $state['field_name'] ?? null)
                ->columnSpanFull(),
        ];
    }
}
