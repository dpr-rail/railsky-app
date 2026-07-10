<?php

namespace App\Filament\Admin\Resources\DeploymentLocationResource\Pages;

use App\Filament\Admin\Resources\DeploymentLocationResource;
use App\Livewire\DeploymentLocationRequirementsMatrix;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;

class ViewDeploymentLocation extends ViewRecord
{
    protected static string $resource = DeploymentLocationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->hasInfolist()
                    ? $this->getInfolistContentComponent()
                    : $this->getFormContentComponent(),
                Livewire::make(
                    DeploymentLocationRequirementsMatrix::class,
                    fn () => ['deploymentLocationId' => $this->getRecord()->id]
                )->columnSpanFull(),
            ]);
    }
}
