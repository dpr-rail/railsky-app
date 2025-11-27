<?php

namespace App\Filament\Resources\ActionPlanTaskTypes\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ActionPlanTaskTypeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tenant_id')
                    ->relationship('tenant', 'name')
                    ->required(),
                TextInput::make('code')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('name_de'),
                Textarea::make('description')
                    ->columnSpanFull(),
                Textarea::make('description_de')
                    ->columnSpanFull(),
                TextInput::make('category'),
                TextInput::make('default_verification_criteria'),
                TextInput::make('default_estimated_hours')
                    ->numeric(),
                Toggle::make('requires_approval_by_default')
                    ->required(),
                TextInput::make('responsible_role'),
                Toggle::make('is_active')
                    ->required(),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
