<?php

namespace App\Filament\Admin\Resources\EmployeeFieldRequirementResource\Pages;

use App\Filament\Admin\Resources\EmployeeFieldRequirementResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEmployeeFieldRequirements extends ListRecords
{
    protected static string $resource = EmployeeFieldRequirementResource::class;

    // Disable authorization for individual table records
    protected function authorizeAccess(): void
    {
        static::authorizeResourceAccess();
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function getTableQuery(): ?\Illuminate\Database\Eloquent\Builder
    {
        // Override to bypass Filament's authorization filtering
        // Return ALL records - authorization is handled at resource level
        return \App\Models\EmployeeFieldRequirement::query()->with('employeeFunction');
    }

    public function getTableRecords(): \Illuminate\Support\Collection|\Illuminate\Contracts\Pagination\Paginator|\Illuminate\Contracts\Pagination\CursorPaginator
    {
        // Bypass parent::getTableRecords() completely to avoid authorization filtering
        // Get the query and paginate manually
        $query = $this->getTableQuery();

        $perPage = $this->getTableRecordsPerPage();

        if ($perPage === 'all') {
            return $query->get();
        }

        return $query->paginate($perPage);
    }
}
