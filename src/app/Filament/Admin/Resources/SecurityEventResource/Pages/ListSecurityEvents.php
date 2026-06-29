<?php

namespace App\Filament\Admin\Resources\SecurityEventResource\Pages;

use App\Filament\Admin\Resources\SecurityEventResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListSecurityEvents extends ListRecords
{
    public $employee_id = null;

    protected $queryString = [
        'employee_id' => ['except' => ''],
    ];

    protected static string $resource = SecurityEventResource::class;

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
