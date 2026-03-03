<?php

namespace App\Filament\Admin\Resources\OperatingUnitResource\Pages;

use App\Filament\Admin\Resources\OperatingUnitResource;
use App\Services\OperatingUnitQuotaService;
use Filament\Forms;
use Filament\Notifications\Notification;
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

        // Determine module based on type
        $moduleCode = $data['type'] === 'evu' ? 'personal_management' : 'infrastructure_management';

        // Check quota
        $quotaService = app(OperatingUnitQuotaService::class);
        $tenant = tenancy()->tenant;
        $quotaCheck = $quotaService->canCreateOperatingUnit($tenant, $moduleCode);

        if (! $quotaCheck['allowed']) {
            Notification::make()
                ->danger()
                ->title('Limit erreicht')
                ->body($quotaCheck['message'])
                ->persistent()
                ->send();

            $this->halt();
        }

        return $data;
    }

    public function form(Schema $schema): Schema
    {
        $tenant = tenancy()->tenant;
        $quotaService = app(OperatingUnitQuotaService::class);

        // Check quota for both module types
        $evuQuota = $quotaService->canCreateOperatingUnit($tenant, 'personal_management');
        $eiuQuota = $quotaService->canCreateOperatingUnit($tenant, 'infrastructure_management');

        // Build type options - only show available types
        $typeOptions = [];
        if ($evuQuota['allowed']) {
            $typeOptions['evu'] = "EVU Betriebsteil (Personalmanagement) - {$evuQuota['current']}/{$evuQuota['max']} genutzt";
        }
        if ($eiuQuota['allowed']) {
            $typeOptions['eiu'] = "EIU Strecke (Infrastrukturmanagement) - {$eiuQuota['current']}/{$eiuQuota['max']} genutzt";
        }

        // Build helper text
        $helperMessages = [];
        if (! $evuQuota['allowed']) {
            $helperMessages[] = "❌ EVU: {$evuQuota['message']}";
        }
        if (! $eiuQuota['allowed']) {
            $helperMessages[] = "❌ EIU: {$eiuQuota['message']}";
        }
        $helperText = ! empty($helperMessages)
            ? implode(' | ', $helperMessages)
            : 'Wählen Sie den Typ basierend auf dem gebuchten Modul';

        return $schema->components([
            Section::make('Betriebsstelle Details')
                ->schema([
                    Forms\Components\Select::make('type')
                        ->label('Typ')
                        ->required()
                        ->options($typeOptions)
                        ->helperText($helperText)
                        ->placeholder(empty($typeOptions) ? 'Keine Kapazität verfügbar' : 'Typ auswählen'),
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
