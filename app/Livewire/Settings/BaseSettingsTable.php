<?php

namespace App\Livewire\Settings;

use Closure;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Schemas\Schema;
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

    /**
     * Reuse a Filament Resource's own form() schema for this settings table's
     * create/edit modals, instead of maintaining a second, drifting copy of the
     * field list here. Every Resource exposes a static form(Schema $schema)
     * method (directly or delegated to a Schemas\*Form class), so this works
     * uniformly across both resource styles used in this codebase.
     *
     * A handful of Infrastructure resources scope their form to a single
     * "active line" (see InfLineAccessService) and expose a second static
     * settingsForm(Schema $schema) method with an explicit, unlocked line_id
     * field for this global, cross-line context — pass 'settingsForm' as
     * $method for those.
     *
     * @param  class-string  $resourceClass
     */
    protected function resourceForm(string $resourceClass, string $method = 'form'): Closure
    {
        return fn (Schema $schema) => $resourceClass::$method($schema);
    }

    public function render()
    {
        return view('livewire.settings.base-settings-table');
    }
}
