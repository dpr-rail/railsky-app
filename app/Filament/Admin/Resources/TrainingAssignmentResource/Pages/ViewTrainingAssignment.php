<?php

namespace App\Filament\Admin\Resources\TrainingAssignmentResource\Pages;

use App\Filament\Admin\Resources\TrainingAssignmentResource;
use App\Livewire\TrainingAssignmentRouteLocationMatrix;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Schema;

class ViewTrainingAssignment extends ViewRecord
{
    protected static string $resource = TrainingAssignmentResource::class;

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
                    TrainingAssignmentRouteLocationMatrix::class,
                    fn () => ['trainingAssignmentId' => $this->getRecord()->id]
                )->columnSpanFull(),
            ]);
    }
}
