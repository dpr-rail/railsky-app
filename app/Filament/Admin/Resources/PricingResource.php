<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Concerns\HasModuleAccess;
use Filament\Resources\Resource;

/**
 * Base for the pricing (Entgelte) resources of the timetable feature.
 * Subclasses set $i18n (key below railsky.infrastructure.pricing.*) and $navigationSort.
 */
abstract class PricingResource extends Resource
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $navigationModule = 'infrastructure';

    /** Prices are configured under Settings → Infrastructure → Pricing, not in the side menu. */
    protected static bool $shouldRegisterNavigation = false;

    protected static string $i18n = '';

    public static function getNavigationLabel(): string
    {
        return static::getPluralLabel();
    }

    public static function getLabel(): string
    {
        return __('railsky.infrastructure.pricing.'.static::$i18n.'.label');
    }

    public static function getPluralLabel(): string
    {
        return __('railsky.infrastructure.pricing.'.static::$i18n.'.plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.infrastructure.pricing.navigation_group');
    }

    /**
     * @return array<string, string>
     */
    protected static function options(string $group): array
    {
        $keys = match ($group) {
            'subject' => ['train_path', 'service'],
            'kind' => ['discount', 'surcharge'],
            'type' => ['percent', 'fixed'],
            'scope' => ['all', 'tariff', 'component'],
            'refund' => ['full', 'partial', 'none'],
            default => [],
        };

        return collect($keys)->mapWithKeys(fn ($k) => [$k => __("railsky.infrastructure.pricing.options.{$group}.{$k}")])->all();
    }

    /**
     * @param  array<int, string>  $keys
     * @return array<string, string>
     */
    protected static function optionList(string $group, array $keys): array
    {
        return collect($keys)->mapWithKeys(fn ($k) => [$k => __("railsky.infrastructure.pricing.options.{$group}.{$k}")])->all();
    }

    protected static function label(string $key): string
    {
        return __('railsky.infrastructure.pricing.labels.'.$key);
    }
}
