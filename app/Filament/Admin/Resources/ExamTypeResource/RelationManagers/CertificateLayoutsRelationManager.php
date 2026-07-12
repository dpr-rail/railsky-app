<?php

namespace App\Filament\Admin\Resources\ExamTypeResource\RelationManagers;

use App\Models\ExamCertificateLayout;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class CertificateLayoutsRelationManager extends RelationManager
{
    protected static string $relationship = 'certificateLayouts';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.sections.basic_information'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label(__('railsky.training.labels.layout_name')),

                        Forms\Components\Textarea::make('description')
                            ->rows(2)
                            ->label(__('railsky.labels.description')),
                    ]),

                Section::make(__('railsky.training.sections.competency_display_configuration'))
                    ->description(__('railsky.training.help.competency_config_description'))
                    ->schema([
                        Forms\Components\Toggle::make('competency_display_config.show_competencies')
                            ->label(__('railsky.training.labels.show_competencies'))
                            ->default(true)
                            ->live()
                            ->helperText(__('railsky.training.help.show_competencies_help')),

                        Forms\Components\Select::make('competency_display_config.display_style')
                            ->label(__('railsky.training.labels.display_style'))
                            ->options([
                                'list' => __('railsky.training.options.display_style.list'),
                                'table' => __('railsky.training.options.display_style.table'),
                                'grouped' => __('railsky.training.options.display_style.grouped'),
                            ])
                            ->default('list')
                            ->visible(fn (Get $get) => $get('competency_display_config.show_competencies')),

                        Forms\Components\TextInput::make('competency_display_config.competency_section_title')
                            ->label(__('railsky.training.labels.section_title'))
                            ->default('Nachgewiesene Kompetenzen')
                            ->visible(fn (Get $get) => $get('competency_display_config.show_competencies')),

                        Grid::make(3)
                            ->schema([
                                Forms\Components\Toggle::make('competency_display_config.show_assessment_date')
                                    ->label(__('railsky.training.labels.show_assessment_date'))
                                    ->default(true),

                                Forms\Components\Toggle::make('competency_display_config.show_examiner_name')
                                    ->label(__('railsky.training.labels.show_examiner_name'))
                                    ->default(false),

                                Forms\Components\Toggle::make('competency_display_config.show_pass_fail_status')
                                    ->label(__('railsky.training.labels.show_pass_fail_status'))
                                    ->default(true),
                            ])
                            ->visible(fn (Get $get) => $get('competency_display_config.show_competencies')),

                        Forms\Components\Toggle::make('competency_display_config.group_by_exam_part')
                            ->label(__('railsky.training.labels.group_by_exam_part'))
                            ->default(false)
                            ->helperText(__('railsky.training.help.group_by_exam_part_help'))
                            ->visible(fn (Get $get) => $get('competency_display_config.show_competencies') && $get('competency_display_config.display_style') === 'grouped'),
                    ]),

                Section::make(__('railsky.training.sections.header_footer'))
                    ->schema([
                        Forms\Components\RichEditor::make('header_html')
                            ->label(__('railsky.training.labels.header_html'))
                            ->helperText(__('railsky.training.help.header_html_help')),

                        Forms\Components\RichEditor::make('footer_html')
                            ->label(__('railsky.training.labels.footer_html'))
                            ->helperText(__('railsky.training.help.footer_html_help')),
                    ])
                    ->collapsed(),

                Section::make(__('railsky.training.sections.layout_configuration'))
                    ->schema([
                        Forms\Components\KeyValue::make('layout_config')
                            ->label(__('railsky.training.labels.style_configuration'))
                            ->helperText(__('railsky.training.help.layout_style_config_help'))
                            ->addActionLabel(__('railsky.training.actions.add_style_property'))
                            ->keyLabel(__('railsky.training.labels.css_property'))
                            ->valueLabel(__('railsky.training.labels.css_value'))
                            ->default([
                                'header_style' => 'text-align: center; padding: 20px;',
                                'footer_style' => 'text-align: center; padding: 10px; font-size: 12px;',
                                'competency_list_style' => 'list-style-type: none; padding: 0;',
                            ]),
                    ])
                    ->collapsed(),

                Forms\Components\Toggle::make('is_active')
                    ->default(true)
                    ->label(__('railsky.labels.active')),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('description')
                    ->limit(50)
                    ->wrap(),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label(__('railsky.labels.active')),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Actions\CreateAction::make(),
            ])
            ->actions([
                Actions\Action::make('preview')
                    ->label(__('railsky.training.labels.preview'))
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(__('railsky.training.labels.certificate_preview'))
                    ->modalDescription(__('railsky.training.help.certificate_preview_description'))
                    ->modalWidth('5xl')
                    ->modalContent(function (ExamCertificateLayout $record) {
                        return view('filament.admin.modals.certificate-layout-preview', [
                            'layout' => $record,
                            'sampleData' => $this->getSampleCertificateData($record),
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('railsky.actions.close')),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Generate sample certificate data for preview
     */
    protected function getSampleCertificateData(ExamCertificateLayout $layout): array
    {
        $examType = $this->getOwnerRecord();

        return [
            'certificate_number' => 'RAIL-'.strtoupper($examType->code).'-2025-001234',
            'issue_date' => now()->format('d.m.Y'),
            'valid_until' => now()->addYears(5)->format('d.m.Y'),
            'employee' => [
                'name' => 'Max Mustermann',
                'personnel_number' => 'EMP-2024-0001',
                'date_of_birth' => '15.03.1985',
            ],
            'exam_type' => [
                'name' => $examType->name,
                'code' => $examType->code,
                'description' => $examType->description ?? 'Sample exam type description',
            ],
            'assessments' => [
                [
                    'sequence_name' => 'Theoretische Prüfung',
                    'exam_date' => now()->subDays(30)->format('d.m.Y'),
                    'result' => 'passed',
                    'examiners' => [
                        ['name' => 'Dr. Anna Schmidt', 'role' => 'lead'],
                        ['name' => 'Thomas Müller', 'role' => 'co_examiner'],
                    ],
                ],
                [
                    'sequence_name' => 'Praktische Prüfung',
                    'exam_date' => now()->subDays(15)->format('d.m.Y'),
                    'result' => 'passed',
                    'examiners' => [
                        ['name' => 'Prof. Hans Weber', 'role' => 'lead'],
                    ],
                ],
                [
                    'sequence_name' => 'Mündliche Prüfung',
                    'exam_date' => now()->subDays(5)->format('d.m.Y'),
                    'result' => 'passed',
                    'examiners' => [
                        ['name' => 'Dr. Anna Schmidt', 'role' => 'lead'],
                        ['name' => 'Maria Fischer', 'role' => 'observer'],
                    ],
                ],
            ],
            'competencies' => [
                [
                    'name' => 'Fahrzeugbedienung',
                    'category' => 'Technische Kompetenz',
                    'assessed_date' => now()->subDays(15)->format('d.m.Y'),
                    'result' => 'passed',
                ],
                [
                    'name' => 'Sicherheitsvorschriften',
                    'category' => 'Regelkenntnis',
                    'assessed_date' => now()->subDays(30)->format('d.m.Y'),
                    'result' => 'passed',
                ],
                [
                    'name' => 'Notfallmanagement',
                    'category' => 'Praktische Kompetenz',
                    'assessed_date' => now()->subDays(15)->format('d.m.Y'),
                    'result' => 'passed',
                ],
                [
                    'name' => 'Kommunikation',
                    'category' => 'Soft Skills',
                    'assessed_date' => now()->subDays(5)->format('d.m.Y'),
                    'result' => 'passed',
                ],
            ],
        ];
    }
}
