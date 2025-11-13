<?php

namespace App\Filament\Resources\MonitoringEvents\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MonitoringEventForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tenant_id')
                    ->relationship('tenant', 'name')
                    ->required(),
                Textarea::make('description')
                    ->required()
                    ->columnSpanFull(),
                Select::make('monitoring_cycle_id')
                    ->relationship('monitoringCycle', 'name')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Toggle::make('is_mandatory')
                    ->required(),
                TextInput::make('evaluation_criteria'),
                Textarea::make('instructions')
                    ->columnSpanFull(),
                TextInput::make('required_documentation'),
                TextInput::make('monitoring_event_type_id')
                    ->required()
                    ->numeric(),
            ]);
    }
}
