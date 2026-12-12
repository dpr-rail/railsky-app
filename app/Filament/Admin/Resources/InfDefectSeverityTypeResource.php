<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfDefectSeverityTypeResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfDefectSeverityType;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfDefectSeverityTypeResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_inspection_management';

    protected static ?string $model = InfDefectSeverityType::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?int $navigationSort = 90;

    public static function getNavigationLabel(): string
    {
        return __('railsky.inspection.resources.severity_type.navigation_label');
    }

    public static function getLabel(): string
    {
        return __('railsky.inspection.resources.severity_type.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.inspection.resources.severity_type.plural_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.infrastructure.navigation.inspection_management');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make()->schema([
                Forms\Components\TextInput::make('code')
                    ->label(t('railsky.labels.code'))
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->alphaDash()
                    ->helperText('Interner Code, nur Buchstaben, Zahlen und Unterstriche. Kann nicht geändert werden sobald Mängel damit verknüpft sind.')
                    ->disabledOn('edit'),

                Forms\Components\TextInput::make('label')
                    ->label(t('railsky.fields.label'))
                    ->required()
                    ->maxLength(100),

                Forms\Components\Select::make('color')
                    ->label(t('railsky.fields.color'))
                    ->options([
                        'danger' => 'Rot (kritisch)',
                        'warning' => 'Orange (Warnung)',
                        'info' => 'Blau (Info)',
                        'success' => 'Grün (OK)',
                        'gray' => 'Grau (neutral)',
                    ])
                    ->required()
                    ->default('gray'),

                Forms\Components\TextInput::make('sort_order')
                    ->label(t('railsky.fields.sort_order'))
                    ->numeric()
                    ->integer()
                    ->default(50)
                    ->helperText('Kleinere Zahl = weiter oben in Auswahllisten.'),

                Forms\Components\Toggle::make('is_active')
                    ->label(t('railsky.fields.is_active'))
                    ->default(true)
                    ->helperText('Inaktive Stufen werden in neuen Formularen nicht angeboten.'),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable()
                    ->width(50),

                Tables\Columns\TextColumn::make('label')
                    ->label(t('railsky.fields.label'))
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('code')
                    ->label(t('railsky.labels.code'))
                    ->badge()
                    ->color(fn ($record) => $record->color),

                Tables\Columns\TextColumn::make('defects_count')
                    ->label('Mängel')
                    ->counts('defects')
                    ->sortable(),

                Tables\Columns\IconColumn::make('is_active')
                    ->label(t('railsky.fields.is_active'))
                    ->boolean(),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make()
                    ->before(function ($record, $action) {
                        if ($record->defects()->exists()) {
                            $action->cancel();
                            Notification::make()
                                ->danger()
                                ->title(__('railsky.notifications.not_deletable'))
                                ->body(__('railsky.notifications.defect_severity_type_in_use'))
                                ->send();
                        }
                    }),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfDefectSeverityTypes::route('/'),
            'create' => Pages\CreateInfDefectSeverityType::route('/create'),
            'edit' => Pages\EditInfDefectSeverityType::route('/{record}/edit'),
        ];
    }
}
