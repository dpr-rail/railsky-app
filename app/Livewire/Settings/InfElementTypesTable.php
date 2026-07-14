<?php

namespace App\Livewire\Settings;

use App\Filament\Admin\Resources\InfElementTypeResource;
use App\Models\InfElementType;
use Filament\Actions;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InfElementTypesTable extends BaseSettingsTable
{
    public function getSectionTitle(): string
    {
        return 'Infrastruktur-Elementtypen';
    }

    public function getSectionDescription(): ?string
    {
        return 'Anlegen und Bearbeiten öffnet das vollständige Elementtyp-Formular (Icon, Farbe, Sichtbarkeit, Schematik, RailML-Zuordnung, …).';
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(InfElementType::query()->with('parent')->orderBy('parent_id')->orderBy('sort_order'))
            ->modelLabel('Infrastruktur-Elementtyp')
            ->pluralModelLabel('Infrastruktur-Elementtypen')
            ->columns([
                TextColumn::make('parent.name_de')->label('Kategorie')->searchable()->sortable()->placeholder('—'),
                TextColumn::make('code')->label('Code')->searchable()->sortable(),
                TextColumn::make('name_de')->label('Name (DE)')->searchable()->sortable(),
                TextColumn::make('name_en')->label('Name (EN)')->searchable(),
            ])
            ->headerActions([
                Actions\Action::make('create')
                    ->label('Neu')
                    ->icon('heroicon-o-plus')
                    ->url(InfElementTypeResource::getUrl('create')),
            ])
            ->recordActions([
                Actions\Action::make('edit')
                    ->label('Bearbeiten')
                    ->icon('heroicon-o-pencil-square')
                    ->url(fn (InfElementType $record) => InfElementTypeResource::getUrl('edit', ['record' => $record])),
                Actions\DeleteAction::make(),
            ]);
    }
}
