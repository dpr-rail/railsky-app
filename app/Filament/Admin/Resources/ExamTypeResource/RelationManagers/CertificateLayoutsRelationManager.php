<?php

namespace App\Filament\Admin\Resources\ExamTypeResource\RelationManagers;

use App\Filament\Admin\Resources\ExamTypeResource\Schemas\ExamCertificateLayoutForm;
use App\Models\ExamCertificateLayout;
use Filament\Actions;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class CertificateLayoutsRelationManager extends RelationManager
{
    protected static string $relationship = 'certificateLayouts';

    public function form(Schema $schema): Schema
    {
        return ExamCertificateLayoutForm::configure($schema);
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
                    ->label(t('railsky.labels.active')),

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
            ->recordActions([
                Actions\Action::make('preview')
                    ->label(t('railsky.training.labels.preview'))
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->modalHeading(t('railsky.training.labels.certificate_preview'))
                    ->modalDescription(t('railsky.training.help.certificate_preview_description'))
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
