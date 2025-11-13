<?php

namespace App\Filament\Admin\Resources\EmployeeResource\Pages;

use App\Filament\Admin\Resources\EmployeeResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEmployees extends ListRecords
{
    protected static string $resource = EmployeeResource::class;

    public function mount(): void
    {
        parent::mount();

        // Clear search filters if not coming from search widget
        // Check if there's a specific session flag indicating we just searched
        if (! session()->has('from_employee_search')) {
            session()->forget('employee_search_filters');
        } else {
            // Remove the flag after one page load
            session()->forget('from_employee_search');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
