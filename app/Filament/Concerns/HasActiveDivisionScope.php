<?php

namespace App\Filament\Concerns;

use App\Services\OperationalDivisionAccessService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Scopes a Filament Resource's table (the list view only — deliberately NOT
 * getEloquentQuery(), which also backs single-record resolution for
 * view/edit/overview pages, hierarchy-chart links and search results; those
 * must keep working regardless of which division happens to be active
 * elsewhere in the UI) to the operational division currently selected via the
 * topbar switcher (OperationalDivisionAccessService). Mirrors how
 * infrastructure resources (e.g. InfElementResource) scope to
 * InfLineAccessService::getActiveLine() — see EmployeeResource for the
 * original, hand-written version of this pattern.
 *
 * Apply in table():
 *   ->modifyQueryUsing(fn (Builder $query) => static::scopeToActiveDivision($query))
 */
trait HasActiveDivisionScope
{
    /**
     * Dot-path from this resource's model to the operational_division_id
     * column: either a direct column name (e.g. 'operational_division_id')
     * or 'relation.column' to scope through a belongsTo/hasOneThrough
     * relation (e.g. 'employee.operational_division_id'). Override per
     * resource if the default doesn't fit — a method, not a property, since
     * PHP rejects a class and trait declaring the same typed property with
     * different default values as an incompatible composition.
     */
    protected static function getActiveDivisionScopeColumn(): string
    {
        return 'employee.operational_division_id';
    }

    /**
     * Public entry point for non-table consumers (e.g. the report builder)
     * that must honour the same active-division scope as the resource list.
     */
    public static function applyActiveDivisionScope(Builder $query): Builder
    {
        return static::scopeToActiveDivision($query);
    }

    protected static function scopeToActiveDivision(Builder $query): Builder
    {
        // Explicitly chosen division, otherwise all divisions the user may access
        // (never "no filter" for users with restricted access).
        return app(OperationalDivisionAccessService::class)->scopeQuery($query, static::getActiveDivisionScopeColumn());
    }
}
