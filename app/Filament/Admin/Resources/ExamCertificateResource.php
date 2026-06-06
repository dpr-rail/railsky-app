<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ExamCertificateResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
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
    use HasSubscriptionAccess;

    protected static ?string $model = ExamCertificate::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-document-check';

    protected static string|UnitEnum|null $navigationGroup = 'Exam Organization';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected static ?int $navigationSort = 13;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Certificate Information')
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->relationship('employee', 'first_name')
                            ->label('Candidate')
                            ->required()
                            ->searchable()
                            ->getOptionLabelFromRecordUsing(fn ($record) => $record->first_name.' '.$record->last_name),

                        Forms\Components\Select::make('exam_type_id')
                            ->relationship('examType', 'name')
                            ->label('Exam Type')
                            ->required(),

                        Forms\Components\Select::make('exam_certificate_layout_id')
                            ->relationship('certificateLayout', 'name')
                            ->label('Certificate Layout'),

                        Forms\Components\TextInput::make('certificate_number')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->label('Certificate Number')
                            ->helperText('Format: {AUTHORITY}-{TYPE}-{YEAR}-{NUMBER}'),

                        Forms\Components\DatePicker::make('issue_date')
                            ->required()
                            ->default(now())
                            ->label('Issue Date'),

                        Forms\Components\DatePicker::make('valid_until')
                            ->label('Valid Until')
                            ->helperText('Leave empty for no expiration'),

                        Forms\Components\Select::make('status')
                            ->options([
                                'draft' => 'Draft',
                                'issued' => 'Issued',
                                'revoked' => 'Revoked',
                            ])
                            ->default('draft')
                            ->required(),
                    ])
                    ->columns(2),

                Section::make('Included Assessments')
                    ->schema([
                        Forms\Components\Repeater::make('included_assessments')
                            ->label('Assessment IDs')
                            ->simple(
                                Forms\Components\TextInput::make('assessment_id')
                                    ->numeric()
                                    ->required()
                            )
                            ->helperText('IDs of approved exam assessments to include in certificate'),
                    ])
                    ->collapsed(),

                Section::make('Certificate Data')
                    ->schema([
                        Forms\Components\KeyValue::make('certificate_data')
                            ->label('Compiled Certificate Data')
                            ->disabled()
                            ->helperText('Automatically compiled from assessments'),
                    ])
                    ->collapsed(),

                Section::make('Revocation')
                    ->schema([
                        Forms\Components\Textarea::make('revocation_reason')
                            ->label('Revocation Reason')
                            ->rows(3),

                        Forms\Components\DateTimePicker::make('revoked_at')
                            ->label('Revoked At')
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
                    ->label('Certificate No.'),

                Tables\Columns\TextColumn::make('employee.first_name')
                    ->label('Candidate')
                    ->formatStateUsing(fn ($record) => $record->employee->first_name.' '.$record->employee->last_name)
                    ->searchable(['employees.first_name', 'employees.last_name'])
                    ->sortable(),

                Tables\Columns\TextColumn::make('examType.name')
                    ->label('Exam Type')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('issue_date')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('valid_until')
                    ->date()
                    ->sortable()
                    ->placeholder('No expiration'),

                Tables\Columns\IconColumn::make('is_valid')
                    ->label('Valid')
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
                        'draft' => 'Draft',
                        'issued' => 'Issued',
                        'revoked' => 'Revoked',
                    ]),

                Tables\Filters\SelectFilter::make('exam_type_id')
                    ->relationship('examType', 'name')
                    ->label('Exam Type'),

                Tables\Filters\Filter::make('valid_only')
                    ->query(fn ($query) => $query->valid())
                    ->label('Valid Certificates Only'),
            ])
            ->actions([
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
                            ->label('Revocation Reason'),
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
