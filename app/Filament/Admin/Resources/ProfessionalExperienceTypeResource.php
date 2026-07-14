<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\ProfessionalExperienceTypeResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\ProfessionalExperienceType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ProfessionalExperienceTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = 'training_management';

    protected static ?string $model = ProfessionalExperienceType::class;

    protected static BackedEnum|string|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.training');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.training.resources.professional_experience_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.training.resources.professional_experience_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.training.resources.professional_experience_type.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Basic Information')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('Name'),

                        Forms\Components\TextInput::make('name_de')
                            ->maxLength(255)
                            ->label('Name (German)'),

                        Forms\Components\TextInput::make('code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50)
                            ->label('Code')
                            ->helperText('Unique identifier for this experience type'),

                        Forms\Components\Textarea::make('description')
                            ->rows(3)
                            ->columnSpanFull()
                            ->label('Description'),

                        Forms\Components\Textarea::make('description_de')
                            ->rows(3)
                            ->columnSpanFull()
                            ->label('Description (German)'),

                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->label('Active'),
                    ])->columns(2),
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
                    ->label('Name'),

                Tables\Columns\TextColumn::make('code')
                    ->searchable()
                    ->sortable()
                    ->badge()
                    ->label('Code'),

                Tables\Columns\TextColumn::make('description')
                    ->limit(50)
                    ->label('Description'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Active'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->label('Created At'),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active')
                    ->placeholder('All')
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only'),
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
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProfessionalExperienceTypes::route('/'),
            'create' => Pages\CreateProfessionalExperienceType::route('/create'),
            'edit' => Pages\EditProfessionalExperienceType::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }
}
