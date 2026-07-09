<?php

namespace App\Filament\Admin\Resources\OperatingUnitResource\Pages;

use App\Filament\Admin\Resources\OperatingUnitResource;
use Filament\Forms;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CreateOperatingUnit extends CreateRecord
{
    protected static string $resource = OperatingUnitResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // No tenant_id needed in multi-database tenancy
        // Data is already in the correct tenant database
        return $data;
    }

    public function form(Schema $schema): Schema
    {
        // Betriebsteile/Strecken are unlimited — no quota check anymore.
        $typeOptions = [
            'evu' => 'EVU Betriebsteil (Personalmanagement)',
            'eiu' => 'EIU Strecke (Infrastrukturmanagement)',
        ];

        return $schema->components([
            Section::make('Betriebsstelle Details')
                ->schema([
                    Forms\Components\Select::make('type')
                        ->label('Typ')
                        ->required()
                        ->options($typeOptions)
                        ->helperText('Wählen Sie den Typ basierend auf dem gebuchten Modul')
                        ->placeholder('Typ auswählen'),
                    Forms\Components\TextInput::make('name')
                        ->label('Name')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('code')
                        ->label('Code')
                        ->required()
                        ->maxLength(10)
                        ->unique(ignoreRecord: true),
                    Forms\Components\Textarea::make('description')
                        ->label('Beschreibung')
                        ->rows(3),
                    Forms\Components\Select::make('status')
                        ->label('Status')
                        ->options([
                            'active' => 'Aktiv',
                            'inactive' => 'Inaktiv',
                        ])
                        ->default('active'),
                ])->columns(2),

            Section::make('Adresse')
                ->schema([
                    Forms\Components\TextInput::make('street')
                        ->label('Straße'),
                    Forms\Components\TextInput::make('city')
                        ->label('Stadt'),
                    Forms\Components\TextInput::make('postal_code')
                        ->label('PLZ'),
                    Forms\Components\TextInput::make('country')
                        ->label('Land')
                        ->default('Germany'),
                ])->columns(2),
        ]);
    }
}
