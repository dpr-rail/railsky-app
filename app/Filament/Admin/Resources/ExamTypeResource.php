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

class ExamTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'exam_organization';

    protected static ?string $model = ExamType::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.exam_organization');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.training.resources.exam_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.training.resources.exam_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.training.resources.exam_type.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('railsky.sections.basic_information'))
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label(t('railsky.training.labels.exam_type_name')),

                        Forms\Components\TextInput::make('name_de')
                            ->maxLength(255)
                            ->label(t('railsky.training.labels.name_german')),

                        Forms\Components\TextInput::make('code')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->regex('/^[A-Z0-9_]+$/')
                            ->helperText(t('railsky.training.help.uppercase_code_hint'))
                            ->label(t('railsky.training.labels.exam_type_code')),

                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->label(t('railsky.labels.description')),

                        Forms\Components\Textarea::make('description_de')
                            ->rows(3)
                            ->label(t('railsky.training.labels.description_german')),

                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->label(t('railsky.labels.active')),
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
                    ->label(t('railsky.training.labels.exam_type')),

                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->label(t('railsky.labels.code')),

                Tables\Columns\TextColumn::make('sequences_count')
                    ->counts('sequences')
                    ->label(t('railsky.training.labels.sequences_count'))
                    ->sortable(),

                Tables\Columns\TextColumn::make('registrations_count')
                    ->counts('registrations')
                    ->label(t('railsky.training.labels.registrations_count'))
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label(t('railsky.labels.active')),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(t('railsky.labels.active'))
                    ->boolean()
                    ->trueLabel(__('railsky.training.filters.active_only'))
                    ->falseLabel(__('railsky.training.filters.inactive_only'))
                    ->native(false),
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
