<?php

namespace App\Filament\Admin\Resources\EmployeeMonitoringResource\Pages;

use App\Filament\Admin\Resources\EmployeeMonitoringResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListEmployeeMonitorings extends ListRecords
{
    protected static string $resource = EmployeeMonitoringResource::class;

    // Store employee_id from URL as a querystring property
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

        // Apply employee_id filter if it exists
        if ($this->employee_id) {
            $query->where('employee_id', $this->employee_id);
        }

        return $query;
    }
}
