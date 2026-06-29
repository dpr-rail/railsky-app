<?php

namespace App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource\Pages;

use App\Filament\Admin\Resources\EmployeeFunctionAssignmentResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListEmployeeFunctionAssignments extends ListRecords
{
    protected static string $resource = EmployeeFunctionAssignmentResource::class;

    public $employee_id = null;

    protected $queryString = [
        'employee_id' => ['except' => ''],
    ];

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function applyFiltersToTableQuery(Builder $query, bool $isResolvingRecord = false): Builder
    {
        $query = parent::applyFiltersToTableQuery($query, $isResolvingRecord);

        if ($this->employee_id) {
            $query->where('employee_id', $this->employee_id);
        }

        return $query;
    }
}
