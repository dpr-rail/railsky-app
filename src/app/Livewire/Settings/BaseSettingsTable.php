<?php

namespace App\Livewire\Settings;

use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Livewire\Component;

abstract class BaseSettingsTable extends Component implements HasActions, HasForms, HasTable
{
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithTable;

    abstract public function table(Table $table): Table;

    abstract public function getSectionTitle(): string;

    public function getSectionDescription(): ?string
    {
        return null;
    }

    public function render()
    {
        return view('livewire.settings.base-settings-table');
    }
}
