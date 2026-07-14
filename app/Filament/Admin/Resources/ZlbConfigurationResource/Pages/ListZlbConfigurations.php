<?php

namespace App\Filament\Admin\Resources\ZlbConfigurationResource\Pages;

use App\Filament\Admin\Resources\ZlbConfigurationResource;
use App\Models\InfLine;
use App\Models\ZlbConfiguration;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListZlbConfigurations extends ListRecords
{
    protected static string $resource = ZlbConfigurationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->visible(fn () => static::lineWithoutConfigurationExists()),
        ];
    }

    /**
     * Whether at least one active line has no ZlbConfiguration yet.
     */
    public static function lineWithoutConfigurationExists(): bool
    {
        return InfLine::active()
            ->whereNotIn('id', ZlbConfiguration::whereNotNull('inf_line_id')->pluck('inf_line_id'))
            ->exists();
    }
}
