<?php

namespace App\Filament\Admin\Resources\SecurityEventResource\Pages;

use App\Filament\Admin\Resources\SecurityEventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateSecurityEvent extends CreateRecord
{
    protected static string $resource = SecurityEventResource::class;

    /**
     * Pre-fills the first "involved persons" repeater row when reached via a link that already
     * knows the employee (and optionally their function) — e.g. the "Hinzufügen" button on the
     * Mitarbeiter-Übersicht's Sicherheitsereignisse section, which can't offer a same-page modal
     * here (this form is a multi-person repeater, not reducible to one employee's record).
     */
    public function mount(): void
    {
        parent::mount();

        $employeeId = request()->query('employee_id');

        if (! $employeeId) {
            return;
        }

        $this->form->fill([
            ...$this->form->getRawState(),
            'involved_persons' => [
                [
                    'employee_id' => $employeeId,
                    'employee_function_assignment_id' => request()->query('employee_function_assignment_id'),
                ],
            ],
        ]);
    }

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tenant_id'] = current_tenant_id();
        $data['event_number'] = \App\Models\SecurityEvent::generateEventNumber();

        return $data;
    }
}
