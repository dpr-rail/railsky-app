<?php

namespace App\Filament\Admin\Pages;

class Dashboard extends \Filament\Pages\Dashboard
{
    public static function shouldRegisterNavigation(array $parameters = []): bool
    {
        try {
            // Only show in navigation when in personnel context;
            // the InfrastructureDashboard handles the infrastructure nav entry.
            return current_module_context() !== 'infrastructure';
        } catch (\Throwable) {
            return true;
        }
    }

    public function mount(): void
    {
        if (current_module_context() === 'infrastructure') {
            $this->redirect(route('filament.admin.pages.infrastructure-dashboard'));
        }
    }
}
