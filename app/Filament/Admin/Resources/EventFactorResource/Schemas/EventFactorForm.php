<?php

namespace App\Filament\Admin\Resources\EventFactorResource\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class EventFactorForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('csv_id')
                    ->required(),
                TextInput::make('code')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('name_de'),
                Textarea::make('definition')
                    ->columnSpanFull(),
                Textarea::make('definition_de')
                    ->columnSpanFull(),
                TextInput::make('type')
                    ->required(),
                TextInput::make('broader'),
                TextInput::make('top_concept_of'),
                TextInput::make('color')
                    ->required()
                    ->default('#6B7280'),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
