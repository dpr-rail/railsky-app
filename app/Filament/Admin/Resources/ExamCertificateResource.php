<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ExamCertificateResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\ExamCertificate;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use UnitEnum;

class ExamCertificateResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected static ?string $model = ExamCertificate::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Exam Organization';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 13;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.training.sections.certificate_information'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->relationship('employee', 'first_name')
                            ->label(__('railsky.training.labels.candidate'))
                            ->required()
                            ->searchable()
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->first_name.' '.$record->last_name),

                        Forms\Components\Select::make('exam_type_id')
                            ->relationship('examType', 'name')
                            ->label(__('railsky.training.labels.exam_type'))
                            ->required(),

                        Forms\Components\Select::make('exam_certificate_layout_id')
                            ->relationship('certificateLayout', 'name')
                            ->label(__('railsky.training.labels.certificate_layout')),

                        Forms\Components\TextInput::make('certificate_number')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->label(__('railsky.training.labels.certificate_number'))
                            ->helperText(t('railsky.training.help.certificate_number_format_help')),

                        Forms\Components\DatePicker::make('issue_date')
                            ->required()
                            ->default(now())
                            ->label(__('railsky.training.labels.issue_date')),

                        Forms\Components\DatePicker::make('valid_until')
                            ->label(__('railsky.training.labels.valid_until'))
                            ->helperText(t('railsky.training.help.valid_until_help')),

                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => __('railsky.training.status.draft'),
                                'issued' => __('railsky.training.status.issued'),
                                'revoked' => __('railsky.training.status.revoked'),
                            ])
                            ->default('draft')
                            ->required(),
                    ])
                    ->columns(2),

                Section::make(__('railsky.training.sections.included_assessments'))
                    ->schema([
                        Forms\Components\Repeater::make('included_assessments')
                            ->label(__('railsky.training.labels.assessment_ids'))
                            ->simple(
                                Forms\Components\TextInput::make('assessment_id')
                                    ->numeric()
                                    ->required()
                            )
                            ->helperText(t('railsky.training.help.assessment_ids_help')),
                    ])
                    ->collapsed(),

                Section::make(__('railsky.training.sections.certificate_data'))
                    ->schema([
                        Forms\Components\KeyValue::make('certificate_data')
                            ->label(__('railsky.training.labels.compiled_certificate_data'))
                            ->disabled()
                            ->helperText(t('railsky.training.help.compiled_data_help')),
                    ])
                    ->collapsed(),

                Section::make(__('railsky.training.sections.revocation'))
                    ->schema([
                        Forms\Components\Textarea::make('revocation_reason')
                            ->label(__('railsky.training.labels.revocation_reason'))
                            ->rows(3),

                        Forms\Components\DateTimePicker::make('revoked_at')
                            ->label(__('railsky.training.labels.revoked_at'))
                            ->disabled(),
                    ])
                    ->visible(fn (Get $get) => $get('status') === 'revoked')
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('certificate_number')
                    ->searchable()
                    ->sortable()
                    ->label(__('railsky.training.labels.certificate_no')),

                Tables\Columns\TextColumn::make('employee.first_name')
                    ->label(__('railsky.training.labels.candidate'))
                    ->formatStateUsing(fn ($record) => $record->employee->first_name.' '.$record->employee->last_name)
                    ->searchable(['employees.first_name', 'employees.last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('examType.name')
                    ->label(__('railsky.training.labels.exam_type'))
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('issue_date')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('valid_until')
                    ->date()
                    ->sortable()
                    ->placeholder(__('railsky.training.labels.no_expiration')),

                Tables\Columns\IconColumn::make('is_valid')
                    ->label(__('railsky.training.labels.valid'))
                    ->boolean()
                    ->getStateUsing(fn ($record) => $record->isValid())
                    ->trueColor('success')
                    ->falseColor('danger'),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'issued' => 'success',
                        'revoked' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => __('railsky.training.status.draft'),
                        'issued' => __('railsky.training.status.issued'),
                        'revoked' => __('railsky.training.status.revoked'),
                    ]),

                Tables\Filters\SelectFilter::make('exam_type_id')
                    ->relationship('examType', 'name')
                    ->label(__('railsky.training.labels.exam_type')),

                Tables\Filters\Filter::make('valid_only')
                    ->query(fn ($query) => $query->valid())
                    ->label(__('railsky.training.filters.valid_certificates_only')),
            ])
            ->recordActions([
                Actions\ViewAction::make(),
                Actions\EditAction::make()
                    ->visible(fn (ExamCertificate $record) => $record->status === 'draft'),
                Actions\Action::make('issue')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (ExamCertificate $record) {
                        $service = app(\App\Services\ExamCertificateService::class);
                        $service->issueCertificate($record);
                    })
                    ->visible(fn (ExamCertificate $record) => $record->status === 'draft'),
                Actions\Action::make('revoke')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->form([
                        Forms\Components\Textarea::make('reason')
                            ->required()
                            ->label(__('railsky.training.labels.revocation_reason')),
                    ])
                    ->action(function (ExamCertificate $record, array $data) {
                        $service = app(\App\Services\ExamCertificateService::class);
                        $service->revokeCertificate($record, $data['reason']);
                    })
                    ->visible(fn (ExamCertificate $record) => $record->status === 'issued'),
                Actions\Action::make('download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('info')
                    ->url(fn (ExamCertificate $record): string => route('filament.admin.resources.exam-certificates.download', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (ExamCertificate $record) => $record->status === 'issued' && $record->pdf_path),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('issue_date', 'desc');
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
            'index' => Pages\ListExamCertificates::route('/'),
            'create' => Pages\CreateExamCertificate::route('/create'),
            'view' => Pages\ViewExamCertificate::route('/{record}'),
            'edit' => Pages\EditExamCertificate::route('/{record}/edit'),
        ];
    }
}
