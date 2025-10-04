<?php

namespace App\Filament\Resources\Tracks\Schemas;

use Filament\Forms;
use Filament\Schemas\Schema;

class TrackForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Filament\Schemas\Components\Section::make('Basic Information')
                    ->schema([
                        Forms\Components\TextInput::make('track_id')
                            ->label('Track ID')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(50),
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('description')
                            ->maxLength(1000)
                            ->rows(3),
                    ])->columns(2),

                Filament\Schemas\Components\Section::make('Technical Specifications')
                    ->schema([
                        Forms\Components\Select::make('track_type')
                            ->required()
                            ->options([
                                'main_line' => 'Main Line',
                                'branch_line' => 'Branch Line',
                                'siding' => 'Siding',
                                'yard_track' => 'Yard Track',
                                'platform_track' => 'Platform Track',
                                'service_track' => 'Service Track',
                            ]),
                        Forms\Components\TextInput::make('length')
                            ->label('Length (m)')
                            ->numeric()
                            ->suffix('m'),
                        Forms\Components\Select::make('gauge')
                            ->options([
                                '1435' => 'Standard Gauge (1435mm)',
                                '1000' => 'Metre Gauge (1000mm)',
                                '1067' => 'Cape Gauge (1067mm)',
                                '1520' => 'Russian Gauge (1520mm)',
                                '1676' => 'Indian Gauge (1676mm)',
                            ])
                            ->default('1435'),
                        Forms\Components\TextInput::make('max_speed')
                            ->label('Max Speed (km/h)')
                            ->numeric()
                            ->suffix('km/h'),
                        Forms\Components\Select::make('electrification_type')
                            ->options([
                                'none' => 'Not Electrified',
                                'ac_15kv' => 'AC 15kV 16.7Hz',
                                'ac_25kv' => 'AC 25kV 50Hz',
                                'dc_750v' => 'DC 750V',
                                'dc_1500v' => 'DC 1500V',
                                'dc_3000v' => 'DC 3000V',
                            ])
                            ->default('none'),
                        Forms\Components\Select::make('status')
                            ->required()
                            ->options([
                                'active' => 'Active',
                                'inactive' => 'Inactive',
                                'under_construction' => 'Under Construction',
                                'maintenance' => 'Under Maintenance',
                                'decommissioned' => 'Decommissioned',
                            ])
                            ->default('active'),
                    ])->columns(3),

                Filament\Schemas\Components\Section::make('Operational Points')
                    ->schema([
                        Forms\Components\Select::make('operational_point_from')
                            ->label('From')
                            ->relationship('operationalPointFrom', 'name')
                            ->searchable()
                            ->preload(),
                        Forms\Components\Select::make('operational_point_to')
                            ->label('To')
                            ->relationship('operationalPointTo', 'name')
                            ->searchable()
                            ->preload(),
                    ])->columns(2),
            ]);
    }
}
