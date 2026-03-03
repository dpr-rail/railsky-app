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
                Section::make('Basic Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('Layout Name'),

                        Forms\Components\Textarea::make('description')
                            ->rows(2)
                            ->label('Description'),
                    ]),

                Section::make('Competency Display Configuration')
                    ->description('Configure how competencies are displayed on the certificate')
                    ->schema([
                        Forms\Components\Toggle::make('competency_display_config.show_competencies')
                            ->label('Show Competencies')
                            ->default(true)
                            ->live()
                            ->helperText('Display the list of assessed competencies on the certificate'),

                        Forms\Components\Select::make('competency_display_config.display_style')
                            ->label('Display Style')
                            ->options([
                                'list' => 'Simple List',
                                'table' => 'Table Format',
                                'grouped' => 'Grouped by Exam Part',
                            ])
                            ->default('list')
                            ->visible(fn (Get $get) => $get('competency_display_config.show_competencies')),

                        Forms\Components\TextInput::make('competency_display_config.competency_section_title')
                            ->label('Section Title')
                            ->default('Nachgewiesene Kompetenzen')
                            ->visible(fn (Get $get) => $get('competency_display_config.show_competencies')),

                        Grid::make(3)
                            ->schema([
                                Forms\Components\Toggle::make('competency_display_config.show_assessment_date')
                                    ->label('Show Assessment Date')
                                    ->default(true),

                                Forms\Components\Toggle::make('competency_display_config.show_examiner_name')
                                    ->label('Show Examiner Name')
                                    ->default(false),

                                Forms\Components\Toggle::make('competency_display_config.show_pass_fail_status')
                                    ->label('Show Pass/Fail Status')
                                    ->default(true),
                            ])
                            ->visible(fn (Get $get) => $get('competency_display_config.show_competencies')),

                        Forms\Components\Toggle::make('competency_display_config.group_by_exam_part')
                            ->label('Group by Exam Part')
                            ->default(false)
                            ->helperText('Group competencies by the exam sequence they were assessed in')
                            ->visible(fn (Get $get) => $get('competency_display_config.show_competencies') && $get('competency_display_config.display_style') === 'grouped'),
                    ]),

                Section::make('Header & Footer')
                    ->schema([
                        Forms\Components\RichEditor::make('header_html')
                            ->label('Header HTML')
                            ->helperText('HTML content for certificate header. Available placeholders: {{candidate_name}}, {{certificate_number}}, {{issue_date}}, {{exam_type}}'),

                        Forms\Components\RichEditor::make('footer_html')
                            ->label('Footer HTML')
                            ->helperText('HTML content for certificate footer. Available placeholders: {{issuer_name}}, {{issuer_signature}}, {{valid_until}}'),
                    ])
                    ->collapsed(),

                Section::make('Layout Configuration')
                    ->schema([
                        Forms\Components\KeyValue::make('layout_config')
                            ->label('Style Configuration')
                            ->helperText('Key-value pairs for CSS styles')
                            ->addActionLabel('Add Style Property')
                            ->keyLabel('CSS Property')
                            ->valueLabel('CSS Value')
                            ->default([
                                'header_style' => 'text-align: center; padding: 20px;',
                                'footer_style' => 'text-align: center; padding: 10px; font-size: 12px;',
                                'competency_list_style' => 'list-style-type: none; padding: 0;',
                            ]),
                    ])
                    ->collapsed(),

                Forms\Components\Toggle::make('is_active')
                    ->default(true)
                    ->label('Active'),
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
                    ->label('Active'),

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
                    ->label('Preview')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading('Certificate Preview')
                    ->modalDescription('Preview of the certificate layout with sample data')
                    ->modalWidth('5xl')
                    ->modalContent(function (ExamCertificateLayout $record) {
                        return view('filament.admin.modals.certificate-layout-preview', [
                            'layout' => $record,
                            'sampleData' => $this->getSampleCertificateData($record),
                        ]);
                    })
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),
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
