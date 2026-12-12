<?php

namespace App\Filament\Admin\Resources\InfElementResource\RelationManagers;

use App\Models\InfElement;
use App\Models\InfElementTypeAttribute;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class AttributeValuesRelationManager extends RelationManager
{
    protected static string $relationship = 'attributeValues';

    public static function getTitle($ownerRecord, string $pageClass): string
    {
        return __('railsky.infrastructure.labels.attributes');
    }

    public function form(Schema $schema): Schema
    {
        $element = $this->getOwnerRecord();
        $availableAttributes = InfElementTypeAttribute::where('element_type_id', $element->element_type_id)
            ->orderBy('display_order')
            ->get();

        return $schema
            ->schema([
                Forms\Components\Select::make('attribute_id')
                    ->label(t('railsky.labels.attribute'))
                    ->options($availableAttributes->mapWithKeys(fn ($attr) => [
                        $attr->id => app()->getLocale() === 'de' ? $attr->label_de : ($attr->label_en ?? $attr->label_de),
                    ]))
                    ->required()
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn ($state, Set $set) => $this->clearValueFields($set)),

                // Dynamic value fields based on data type
                Forms\Components\TextInput::make('value_string')
                    ->label(t('railsky.labels.value'))
                    ->visible(fn (Get $get) => $this->getAttributeDataType($get('attribute_id')) === 'string')
                    ->maxLength(65535),

                Forms\Components\Textarea::make('value_string')
                    ->label(t('railsky.labels.value'))
                    ->visible(fn (Get $get) => $this->getAttributeDataType($get('attribute_id')) === 'text')
                    ->rows(3),

                Forms\Components\TextInput::make('value_integer')
                    ->label(t('railsky.labels.value'))
                    ->visible(fn (Get $get) => $this->getAttributeDataType($get('attribute_id')) === 'integer')
                    ->numeric()
                    ->integer(),

                Forms\Components\TextInput::make('value_decimal')
                    ->label(t('railsky.labels.value'))
                    ->visible(fn (Get $get) => $this->getAttributeDataType($get('attribute_id')) === 'decimal')
                    ->numeric()
                    ->step(0.000001),

                Forms\Components\Toggle::make('value_boolean')
                    ->label(t('railsky.labels.value'))
                    ->visible(fn (Get $get) => $this->getAttributeDataType($get('attribute_id')) === 'boolean'),

                Forms\Components\DatePicker::make('value_date')
                    ->label(t('railsky.labels.value'))
                    ->visible(fn (Get $get) => $this->getAttributeDataType($get('attribute_id')) === 'date'),

                Forms\Components\DateTimePicker::make('value_datetime')
                    ->label(t('railsky.labels.value'))
                    ->visible(fn (Get $get) => $this->getAttributeDataType($get('attribute_id')) === 'datetime'),

                Forms\Components\Select::make('value_string')
                    ->label(t('railsky.labels.value'))
                    ->visible(fn (Get $get) => $this->getAttributeDataType($get('attribute_id')) === 'enum')
                    ->options(fn (Get $get) => $this->getEnumOptions($get('attribute_id'))),

                Forms\Components\Select::make('value_reference')
                    ->label(t('railsky.labels.value'))
                    ->visible(fn (Get $get) => $this->getAttributeDataType($get('attribute_id')) === 'reference')
                    ->options(fn (Get $get) => $this->getReferenceOptions($get('attribute_id')))
                    ->searchable(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('attribute.label_de')
            ->columns([
                Tables\Columns\TextColumn::make('attribute.label_de')
                    ->label(t('railsky.labels.attribute'))
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('attribute.data_type')
                    ->label(t('railsky.labels.type'))
                    ->badge()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('display_value')
                    ->label(t('railsky.labels.value'))
                    ->wrap(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label(t('railsky.labels.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Actions\CreateAction::make(),
            ])
            ->recordActions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected function getAttributeDataType(?int $attributeId): ?string
    {
        if (! $attributeId) {
            return null;
        }

        return InfElementTypeAttribute::find($attributeId)?->data_type;
    }

    protected function getEnumOptions(?int $attributeId): array
    {
        if (! $attributeId) {
            return [];
        }

        $attribute = InfElementTypeAttribute::find($attributeId);

        if (! $attribute || ! $attribute->enum_options) {
            return [];
        }

        $locale = app()->getLocale();

        return collect($attribute->enum_options)->mapWithKeys(fn ($option) => [
            $option['value'] => $locale === 'de'
                ? ($option['label_de'] ?? $option['value'])
                : ($option['label_en'] ?? $option['label_de'] ?? $option['value']),
        ])->toArray();
    }

    protected function getReferenceOptions(?int $attributeId): array
    {
        if (! $attributeId) {
            return [];
        }

        $attribute = InfElementTypeAttribute::find($attributeId);

        if (! $attribute || ! $attribute->reference_element_type_id) {
            return [];
        }

        // Get elements of the referenced type on the same line
        $element = $this->getOwnerRecord();

        return InfElement::where('line_id', $element->line_id)
            ->where('element_type_id', $attribute->reference_element_type_id)
            ->orderBy('km_from')
            ->get()
            ->mapWithKeys(fn ($el) => [$el->id => "{$el->code} - {$el->name}"])
            ->toArray();
    }

    protected function clearValueFields(Set $set): void
    {
        $set('value_string', null);
        $set('value_integer', null);
        $set('value_decimal', null);
        $set('value_boolean', null);
        $set('value_date', null);
        $set('value_datetime', null);
        $set('value_reference', null);
    }
}
