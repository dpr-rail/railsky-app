<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasSubscriptionAccess;

use App\Filament\Admin\Resources\LanguageSkillResource\Pages;
use App\Models\LanguageSkill;
use App\Models\Employee;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Actions;
use Filament\Tables\Table;
// use Filament\Actions\ViewAction;
// use Filament\Actions\EditAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\BulkActionGroup;
// use Filament\Actions\DeleteBulkAction;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;

class LanguageSkillResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = LanguageSkill::class;
    protected static ?string $requiredModule = 'personnel_module';
    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = "heroicon-o-language";

    protected static ?string $navigationLabel = null;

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
                Section::make('Sprachkenntnisse')
                    ->schema([
                        Forms\Components\Select::make('employee_id')
                            ->label('Mitarbeiter')
                            ->relationship('employee', 'last_name')
                            ->getOptionLabelFromRecordUsing(fn ($record) => "{$record->employee_number} - {$record->first_name} {$record->last_name}")
                            ->searchable(['first_name', 'last_name', 'employee_number'])
                            ->required(),
                        Forms\Components\Select::make('language')
                            ->label('Sprache')
                            ->options([
                                'german' => 'Deutsch',
                                'english' => 'Englisch',
                                'french' => 'Französisch',
                                'spanish' => 'Spanisch',
                                'italian' => 'Italienisch',
                                'portuguese' => 'Portugiesisch',
                                'dutch' => 'Niederländisch',
                                'polish' => 'Polnisch',
                                'czech' => 'Tschechisch',
                                'slovak' => 'Slowakisch',
                                'hungarian' => 'Ungarisch',
                                'russian' => 'Russisch',
                                'turkish' => 'Türkisch',
                                'arabic' => 'Arabisch',
                                'chinese' => 'Chinesisch',
                                'japanese' => 'Japanisch',
                                'other' => 'Andere',
                            ])
                            ->required()
                            ->searchable(),
                        Forms\Components\Select::make('level')
                            ->label('Sprachniveau')
                            ->options([
                                'A1' => 'A1 - Anfänger',
                                'A2' => 'A2 - Grundlegende Kenntnisse',
                                'B1' => 'B1 - Fortgeschrittene Sprachverwendung',
                                'B2' => 'B2 - Selbstständige Sprachverwendung',
                                'C1' => 'C1 - Fachkundige Sprachkenntnisse',
                                'C2' => 'C2 - Annähernd muttersprachliche Kenntnisse',
                                'native' => 'Muttersprache',
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('certificate')
                            ->label('Zertifikat')
                            ->maxLength(255),
                        Forms\Components\DatePicker::make('certificate_date')
                            ->label('Zertifikatsdatum'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('employee.employee_number')
                    ->label('Mitarbeiter Nr.')
                    ->searchable(),
                Tables\Columns\TextColumn::make('employee.full_name')
                    ->label('Name')
                    ->getStateUsing(fn ($record) => $record->employee->first_name . ' ' . $record->employee->last_name)
                    ->searchable(['employee.first_name', 'employee.last_name']),
                Tables\Columns\SelectColumn::make('language')
                    ->label('Sprache')
                    ->options([
                        'german' => 'Deutsch',
                        'english' => 'Englisch',
                        'french' => 'Französisch',
                        'spanish' => 'Spanisch',
                        'italian' => 'Italienisch',
                        'portuguese' => 'Portugiesisch',
                        'dutch' => 'Niederländisch',
                        'polish' => 'Polnisch',
                        'czech' => 'Tschechisch',
                        'slovak' => 'Slowakisch',
                        'hungarian' => 'Ungarisch',
                        'russian' => 'Russisch',
                        'turkish' => 'Türkisch',
                        'arabic' => 'Arabisch',
                        'chinese' => 'Chinesisch',
                        'japanese' => 'Japanisch',
                        'other' => 'Andere',
                    ]),
                Tables\Columns\BadgeColumn::make('level')
                    ->label('Niveau')
                    ->colors([
                        'danger' => ['A1', 'A2'],
                        'warning' => ['B1', 'B2'],
                        'success' => ['C1', 'C2', 'native'],
                    ]),
                Tables\Columns\TextColumn::make('certificate')
                    ->label('Zertifikat')
                    ->limit(30),
                Tables\Columns\TextColumn::make('certificate_date')
                    ->label('Zertifikatsdatum')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('language')
                    ->label('Sprache')
                    ->options([
                        'german' => 'Deutsch',
                        'english' => 'Englisch',
                        'french' => 'Französisch',
                        'spanish' => 'Spanisch',
                        'italian' => 'Italienisch',
                        'other' => 'Andere',
                    ]),
                Tables\Filters\SelectFilter::make('level')
                    ->label('Sprachniveau')
                    ->options([
                        'A1' => 'A1 - Anfänger',
                        'A2' => 'A2 - Grundlegende Kenntnisse',
                        'B1' => 'B1 - Fortgeschrittene Sprachverwendung',
                        'B2' => 'B2 - Selbstständige Sprachverwendung',
                        'C1' => 'C1 - Fachkundige Sprachkenntnisse',
                        'C2' => 'C2 - Annähernd muttersprachliche Kenntnisse',
                        'native' => 'Muttersprache',
                    ]),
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
            ->whereHas('employee', function ($query) {
                $query->where('tenant_id', auth()->user()?->tenant_id);
            });
    }
}