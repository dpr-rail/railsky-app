<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\LanguageSkillResource\Pages;
use App\Filament\Concerns\HasActiveDivisionScope;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\LanguageSkill;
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

class LanguageSkillResource extends Resource
{
    use HasActiveDivisionScope, HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static ?string $navigationModule = 'personnel';

    protected static ?string $model = LanguageSkill::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-language';

    protected static ?string $navigationLabel = null;

    protected static ?int $navigationSort = 5;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.language_skill.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.language_skill.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.language_skill.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.personnel_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make(__('railsky.sections.language_skill_details'))
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label(t('railsky.labels.employee'))
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                            ->searchable(['first_name', 'last_name', 'employee_number'])
                            ->required(),
                        Forms\Components\Select::make('language')
                            ->label(t('railsky.labels.language'))
                            ->options([
                                'german' => __('railsky.options.language.german'),
                                'english' => __('railsky.options.language.english'),
                                'french' => __('railsky.options.language.french'),
                                'spanish' => __('railsky.options.language.spanish'),
                                'italian' => __('railsky.options.language.italian'),
                                'portuguese' => __('railsky.options.language.portuguese'),
                                'dutch' => __('railsky.options.language.dutch'),
                                'polish' => __('railsky.options.language.polish'),
                                'czech' => __('railsky.options.language.czech'),
                                'slovak' => __('railsky.options.language.slovak'),
                                'hungarian' => __('railsky.options.language.hungarian'),
                                'russian' => __('railsky.options.language.russian'),
                                'turkish' => __('railsky.options.language.turkish'),
                                'arabic' => __('railsky.options.language.arabic'),
                                'chinese' => __('railsky.options.language.chinese'),
                                'japanese' => __('railsky.options.language.japanese'),
                                'other' => __('railsky.options.language.other'),
                            ])
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('level')
                            ->label(t('railsky.labels.language_level'))
                            ->options([
                                'A1' => __('railsky.options.language_level.a1'),
                                'A2' => __('railsky.options.language_level.a2'),
                                'B1' => __('railsky.options.language_level.b1'),
                                'B2' => __('railsky.options.language_level.b2'),
                                'C1' => __('railsky.options.language_level.c1'),
                                'C2' => __('railsky.options.language_level.c2'),
                                'native' => __('railsky.options.language_level.native'),
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('certificate')
                            ->label(t('railsky.labels.certificate'))
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('certificate_date')
                            ->label(t('railsky.labels.certificate_date')),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => static::scopeToActiveDivision($query))
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label(t('railsky.labels.employee_number_short'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label(t('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->employee->first_name.' '.$record->employee->last_name)
                    ->searchable(['employee.first_name', 'employee.last_name']),
                Tables\Columns\SelectColumn::make('language')
                    ->label(t('railsky.labels.language'))
                    ->options([
                        'german' => __('railsky.options.language.german'),
                        'english' => __('railsky.options.language.english'),
                        'french' => __('railsky.options.language.french'),
                        'spanish' => __('railsky.options.language.spanish'),
                        'italian' => __('railsky.options.language.italian'),
                        'portuguese' => __('railsky.options.language.portuguese'),
                        'dutch' => __('railsky.options.language.dutch'),
                        'polish' => __('railsky.options.language.polish'),
                        'czech' => __('railsky.options.language.czech'),
                        'slovak' => __('railsky.options.language.slovak'),
                        'hungarian' => __('railsky.options.language.hungarian'),
                        'russian' => __('railsky.options.language.russian'),
                        'turkish' => __('railsky.options.language.turkish'),
                        'arabic' => __('railsky.options.language.arabic'),
                        'chinese' => __('railsky.options.language.chinese'),
                        'japanese' => __('railsky.options.language.japanese'),
                        'other' => __('railsky.options.language.other'),
                    ]),
                Tables\Columns\BadgeColumn::make('level')
                    ->label(t('railsky.labels.level_short'))
                    ->colors([
                        'danger' => ['A1', 'A2'],
                        'warning' => ['B1', 'B2'],
                        'success' => ['C1', 'C2', 'native'],
                    ]),
                Tables\Columns\TextColumn::make('certificate')
                    ->label(t('railsky.labels.certificate'))
                    ->limit(30),
                Tables\Columns\TextColumn::make('certificate_date')
                    ->label(t('railsky.labels.certificate_date'))
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('language')
                    ->label(t('railsky.labels.language'))
                    ->options([
                        'german' => __('railsky.options.language.german'),
                        'english' => __('railsky.options.language.english'),
                        'french' => __('railsky.options.language.french'),
                        'spanish' => __('railsky.options.language.spanish'),
                        'italian' => __('railsky.options.language.italian'),
                        'other' => __('railsky.options.language.other'),
                    ]),
                Tables\Filters\SelectFilter::make('level')
                    ->label(t('railsky.labels.language_level'))
                    ->options([
                        'A1' => __('railsky.options.language_level.a1'),
                        'A2' => __('railsky.options.language_level.a2'),
                        'B1' => __('railsky.options.language_level.b1'),
                        'B2' => __('railsky.options.language_level.b2'),
                        'C1' => __('railsky.options.language_level.c1'),
                        'C2' => __('railsky.options.language_level.c2'),
                        'native' => __('railsky.options.language_level.native'),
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
            ->defaultSort('employee.last_name');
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
            'index' => Pages\ListLanguageSkills::route('/'),
            'create' => Pages\CreateLanguageSkill::route('/create'),
            'view' => Pages\ViewLanguageSkill::route('/{record}'),
            'edit' => Pages\EditLanguageSkill::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereHas('employee', function ($query) {});
    }
}
