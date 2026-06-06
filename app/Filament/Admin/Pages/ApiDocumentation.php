<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use Filament\Pages\Page;

class ApiDocumentation extends Page
{
    use HasSubscriptionAccess;

    protected string $view = 'filament.admin.pages.api-documentation';

    protected static ?int $navigationSort = 91;

    protected static bool $shouldRegisterNavigation = false;

    /**
     * API Documentation requires api_access feature OR personnel_module
     * (checked dynamically via Permission Matrix in HasSubscriptionAccess trait)
     */
    protected static ?string $requiredModule = null; // Set dynamically

    protected static ?string $requiredFeature = null; // Set dynamically

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-code-bracket';
    }

    public static function getNavigationLabel(): string
    {
        return 'API Documentation';
    }

    public static function getNavigationGroup(): ?string
    {
        return 'System';
    }

    public function getTitle(): string
    {
        return 'API Documentation';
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
        $tenant = tenant();
        if (! $tenant) {
            return false;
        }

        // Check if tenant has personal_management module (correct code)
        return $tenant->hasModule('personal_management');
    }

    public function canAccessInfrastructureApi(): bool
    {
        $tenant = tenant();
        if (! $tenant) {
            return false;
        }

        // Check if tenant has infrastructure_module (when implemented)
        return $tenant->hasModule('infrastructure_module');
    }

    public function hasApiKey(): bool
    {
        $tenant = tenant();
        if (! $tenant) {
            return false;
        }

        // ApiKey lives in central database, so we need to use the correct connection
        return \App\Models\ApiKey::on('pgsql') // Central database connection
            ->where('tenant_id', $tenant->id)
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
