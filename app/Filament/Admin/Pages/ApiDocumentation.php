<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use Filament\Pages\Page;

class ApiDocumentation extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = 'api_access';

    protected string $view = 'filament.admin.pages.api-documentation';

    protected static ?int $navigationSort = 91;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-code-bracket';
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.pages.api_documentation.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return 'System';
    }

    public function getTitle(): string
    {
        return __('railsky.pages.api_documentation.title');
    }

    public function getSwaggerPersonnelUrl(): string
    {
        return url('/docs/personnel');
    }

    public function getSwaggerAuthUrl(): string
    {
        return url('/docs/authentication');
    }

    public function canAccessPersonnelApi(): bool
    {
        return current_tenant()->hasModule('personal_management');
    }

    public function canAccessInfrastructureApi(): bool
    {
        return current_tenant()->hasModule('infrastructure_module');
    }

    public function hasApiKey(): bool
    {
        return \App\Models\ApiKey::where('tenant_id', current_tenant_id())
            ->where('is_active', true)
            ->exists();
    }

    public function getViewData(): array
    {
        return [
            'can_access_personnel' => $this->canAccessPersonnelApi(),
            'can_access_infrastructure' => $this->canAccessInfrastructureApi(),
            'has_api_key' => $this->hasApiKey(),
            'swagger_personnel_url' => $this->getSwaggerPersonnelUrl(),
            'swagger_auth_url' => $this->getSwaggerAuthUrl(),
        ];
    }
}
