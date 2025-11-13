<?php

namespace App\Filament\Admin\Resources\EmployeeHierarchyResource\Pages;

use App\Filament\Admin\Resources\EmployeeHierarchyResource;
use Filament\Actions;
use Filament\Resources\Pages\Page;

class ListEmployeeHierarchies extends Page
{
    protected static string $resource = EmployeeHierarchyResource::class;

    protected string $view = 'filament.pages.employee-hierarchy-chart';

    protected function getHeaderActions(): array
    {
        return [
            // Optional: Add actions for creating/editing hierarchy
        ];
    }

    public function getTitle(): string
    {
        return __('railsky.resources.employee_hierarchy.plural_label');
    }
}
