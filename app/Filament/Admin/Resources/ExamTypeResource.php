<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ExamTypeResource\Pages;
use App\Filament\Admin\Resources\ExamTypeResource\RelationManagers;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\ExamType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use UnitEnum;

class ExamTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected static ?string $model = ExamType::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Exam Organization';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('Exam Type Name'),

                        Forms\Components\TextInput::make('name_de')
                            ->maxLength(255)
                            ->label('Name (German)'),

                        Forms\Components\TextInput::make('code')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->regex('/^[A-Z0-9_]+$/')
                            ->helperText('Use uppercase letters, numbers, and underscores only')
                            ->label('Exam Type Code'),

                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->label('Description'),

                        Forms\Components\Textarea::make('description_de')
                            ->rows(3)
                            ->label('Description (German)'),

                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->label('Active'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('display_name')
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction))
                    ->label('Exam Type'),

                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->label('Code'),

                Tables\Columns\TextColumn::make('sequences_count')
                    ->counts('sequences')
                    ->label('Sequences')
                    ->sortable(),

                Tables\Columns\TextColumn::make('registrations_count')
                    ->counts('registrations')
                    ->label('Registrations')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only')
                    ->native(false),
            ])
            ->actions([
                Actions\ViewAction::make(),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\SequencesRelationManager::class,
            RelationManagers\RegistrationFormsRelationManager::class,
            RelationManagers\AssessmentFormsRelationManager::class,
            RelationManagers\CertificateLayoutsRelationManager::class,
            RelationManagers\EligibilityCriteriaRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExamTypes::route('/'),
            'create' => Pages\CreateExamType::route('/create'),
            'view' => Pages\ViewExamType::route('/{record}'),
            'edit' => Pages\EditExamType::route('/{record}/edit'),
        ];
    }
}
