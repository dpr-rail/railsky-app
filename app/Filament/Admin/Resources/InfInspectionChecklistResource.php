<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\InfInspectionChecklistResource\Pages;
use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfElementType;
use App\Models\InfInspectionChecklist;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class InfInspectionChecklistResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_inspection_management';

    protected static ?string $model = InfInspectionChecklist::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 13;

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.infrastructure.navigation.inspection_management');
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.inspection.resources.checklist.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('railsky.inspection.resources.checklist.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('railsky.inspection.resources.checklist.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make()->schema([
                Forms\Components\Select::make('element_type_id')
                    ->label(__('railsky.infrastructure.labels.element_type'))
                    ->options(InfElementType::where('is_active', true)->orderBy('name_de')->pluck('name_de', 'id'))
                    ->required()
                    ->searchable(),

                Forms\Components\TextInput::make('name')
                    ->label(__('railsky.fields.name'))
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('name_de')
                    ->label('Name (Deutsch)')
                    ->maxLength(255),

                Forms\Components\Textarea::make('description')
                    ->label(__('railsky.fields.description'))
                    ->rows(3)
                    ->columnSpanFull(),

                Forms\Components\Textarea::make('description_de')
                    ->label('Beschreibung (Deutsch)')
                    ->rows(3)
                    ->columnSpanFull(),

                Forms\Components\TextInput::make('sort_order')
                    ->label(__('railsky.labels.sort_order'))
                    ->numeric()
                    ->default(0),

                Forms\Components\Toggle::make('is_active')
                    ->label(__('railsky.labels.is_active'))
                    ->default(true),

                Forms\Components\FileUpload::make('photos')
                    ->label(__('railsky.inspection.labels.reference_photos'))
                    ->multiple()
                    ->image()
                    ->directory('checklist-photos')
                    ->columnSpanFull(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('display_name')
                    ->label(__('railsky.fields.name'))
                    ->getStateUsing(fn ($record) => $record->display_name)
                    ->searchable(['name', 'name_de'])
                    ->sortable(query: fn ($query, string $direction) => $query->orderBy('name', $direction)),

                Tables\Columns\TextColumn::make('elementType.name_de')
                    ->label(__('railsky.infrastructure.labels.element_type'))
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('items_count')
                    ->label(__('railsky.inspection.resources.checklist_item.plural_label'))
                    ->counts('items')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\IconColumn::make('is_active')
                    ->label(__('railsky.labels.is_active'))
                    ->boolean()
                    ->sortable(),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label(__('railsky.labels.sort_order'))
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('element_type_id')
                    ->label(__('railsky.infrastructure.labels.element_type'))
                    ->options(InfElementType::where('is_active', true)->orderBy('name_de')->pluck('name_de', 'id'))
                    ->searchable(),

                Tables\Filters\TernaryFilter::make('is_active')
                    ->label(__('railsky.labels.is_active')),
            ])
            ->recordActions([
                Actions\Action::make('manage_items')
                    ->label(__('railsky.inspection.resources.checklist_item.plural_label'))
                    ->icon('heroicon-o-list-bullet')
                    ->url(fn ($record) => static::getUrl('manage-items', ['record' => $record])),
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('sort_order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListInfInspectionChecklists::route('/'),
            'create' => Pages\CreateInfInspectionChecklist::route('/create'),
            'edit' => Pages\EditInfInspectionChecklist::route('/{record}/edit'),
            'manage-items' => Pages\ManageChecklistItems::route('/{record}/items'),
        ];
    }
}
