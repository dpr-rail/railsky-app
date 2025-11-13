<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\QualificationTypeResource\Pages;
use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\QualificationType;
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
use Illuminate\Database\Eloquent\SoftDeletingScope;

class QualificationTypeResource extends Resource
{
    use HasSubscriptionAccess;

    protected static ?string $model = QualificationType::class;

    protected static ?string $requiredModule = 'personal_management';

    protected static ?string $requiredFeature = null;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('railsky.resources.qualification_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.resources.qualification_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.resources.qualification_type.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.master_data');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Grunddaten')
                    ->schema([
                        Forms\Components\TextInput::make('code')
                            ->label('Code')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Forms\Components\TextInput::make('name')
                            ->label('Name (Englisch)')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('name_de')
                            ->label('Name (Deutsch)')
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->label('Beschreibung')
                            ->rows(3),
                    ])->columns(2),

                Section::make('Kategorisierung')
                    ->schema([
                        Forms\Components\Select::make('category')
                            ->label('Kategorie')
                            ->options(QualificationType::CATEGORIES)
                            ->default('regular')
                            ->required()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if ($state !== 'additional_certificate') {
                                    $set('additional_certificate_section', null);
                                }
                            }),
                        Forms\Components\Select::make('additional_certificate_section')
                            ->label('Zusatzbescheinigungsabschnitt')
                            ->options(QualificationType::ADDITIONAL_CERTIFICATE_SECTIONS)
                            ->nullable()
                            ->visible(fn (callable $get) => $get('category') === 'additional_certificate')
                            ->helperText(__('railsky.help.certificate_section')),
                    ])->columns(2),

                Section::make('Gültigkeit und Anforderungen')
                    ->schema([
                        Forms\Components\TextInput::make('validity_months')
                            ->label('Gültigkeitsdauer (Monate)')
                            ->numeric()
                            ->helperText(__('railsky.help.renewal_months')),
                        Forms\Components\Toggle::make('requires_medical')
                            ->label('Medizinische Untersuchung erforderlich')
                            ->default(false),
                        Forms\Components\Toggle::make('requires_exam')
                            ->label('Prüfung erforderlich')
                            ->default(false),
                        Forms\Components\Toggle::make('is_active')
                            ->label('Aktiv')
                            ->default(true),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')
                    ->label('Code')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('display_name')
                    ->label('Name')
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de']),
                Tables\Columns\BadgeColumn::make('category')
                    ->label('Kategorie')
                    ->colors([
                        'secondary' => 'regular',
                        'primary' => 'additional_certificate',
                    ])
                    ->formatStateUsing(fn ($state) => QualificationType::CATEGORIES[$state] ?? $state),
                Tables\Columns\TextColumn::make('additional_certificate_section')
                    ->label('Abschnitt')
                    ->formatStateUsing(fn ($state) => $state ? QualificationType::ADDITIONAL_CERTIFICATE_SECTIONS[$state] : '-')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('validity_months')
                    ->label('Gültigkeit (Monate)')
                    ->numeric()
                    ->placeholder('-'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktiv')
                    ->boolean(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Erstellt am')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        '1' => 'Aktiv',
                        '0' => 'Inaktiv',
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
                    Actions\RestoreBulkAction::make(),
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
            'index' => Pages\ListQualificationTypes::route('/'),
            'create' => Pages\CreateQualificationType::route('/create'),
            'view' => Pages\ViewQualificationType::route('/{record}'),
            'edit' => Pages\EditQualificationType::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
