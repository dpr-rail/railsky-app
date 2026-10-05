<?php

namespace App\Services;

use App\Models\OperationalDivision;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

class OperationalDivisionAccessService
{
    const SESSION_KEY_ACTIVE_DIVISION = 'active_operational_division_id';

    /**
     * Session value marking an explicit "Alle Betriebsteile" choice. Since "all
     * divisions the user may access" is also the default, this is equivalent to
     * the session key being absent; it only keeps the top-bar highlight explicit.
     * Not a valid OperationalDivision id, so it can share the same session key.
     */
    const ALL_DIVISIONS_SENTINEL = 'all';

    const CACHE_TTL = 300;

    /**
     * The division the user explicitly narrowed their view to, or null — which
     * means "all divisions the user may access" (the default; see scopeDivisionIds()).
     * Nothing is selected automatically, so a hidden selection can never make
     * lists look empty.
     */
    public function getActiveDivision(?User $user = null): ?OperationalDivision
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return null;
        }

        $activeId = Session::get(self::SESSION_KEY_ACTIVE_DIVISION);

        if (! $activeId || $activeId === self::ALL_DIVISIONS_SENTINEL) {
            return null;
        }

        $division = OperationalDivision::find($activeId);

        return $division && $this->hasAccessToDivision($user, $division) ? $division : null;
    }

    /**
     * Division ids the user's data is limited to; null = unrestricted (personnel
     * admins see every division, including inactive ones).
     *
     * @return list<int>|null
     */
    public function accessibleDivisionIds(?User $user = null): ?array
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return [];
        }

        return $this->isPersonnelAdmin($user) ? null : $this->getAccessibleDivisions($user)->pluck('id')->all();
    }

    /**
     * The divisions all personnel data (lists, dashboards, reports) is read from:
     * the one the user explicitly picked, otherwise every division they may access.
     * null = no restriction.
     *
     * @return list<int>|null
     */
    public function scopeDivisionIds(?User $user = null): ?array
    {
        $active = $this->getActiveDivision($user);

        return $active ? [$active->id] : $this->accessibleDivisionIds($user);
    }

    /**
     * Restrict a query to the divisions in scope. $column is a direct column
     * ("operational_division_id") or "relation.column" to scope through a relation.
     */
    public function scopeQuery(\Illuminate\Database\Eloquent\Builder $query, string $column, ?User $user = null): \Illuminate\Database\Eloquent\Builder
    {
        $ids = $this->scopeDivisionIds($user);

        if ($ids === null) {
            return $query;
        }

        if (str_contains($column, '.')) {
            [$relation, $relatedColumn] = explode('.', $column, 2);

            return $query->whereHas($relation, fn ($q) => $q->whereIn($relatedColumn, $ids));
        }

        return $query->whereIn($column, $ids);
    }

    public function setActiveDivision(OperationalDivision $division, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user || ! $this->hasAccessToDivision($user, $division)) {
            return false;
        }
        Session::put(self::SESSION_KEY_ACTIVE_DIVISION, $division->id);

        return true;
    }

    /**
     * Explicitly go back to "Alle Betriebsteile": every division the user has
     * access to (also what you get after clearActiveDivision()).
     */
    public function selectAllDivisions(?User $user = null): bool
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return false;
        }
        Session::put(self::SESSION_KEY_ACTIVE_DIVISION, self::ALL_DIVISIONS_SENTINEL);

        return true;
    }

    public function isAllDivisionsSelected(): bool
    {
        return Session::get(self::SESSION_KEY_ACTIVE_DIVISION) === self::ALL_DIVISIONS_SENTINEL;
    }

    public function clearActiveDivision(): void
    {
        Session::forget(self::SESSION_KEY_ACTIVE_DIVISION);
    }

    public function getAccessibleDivisions(?User $user = null): Collection
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return collect();
        }

        $cacheKey = "user_{$user->id}_accessible_divisions";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($user) {
            if ($this->isPersonnelAdmin($user)) {
                return OperationalDivision::active()->orderBy('code')->orderBy('name')->get();
            }

            return OperationalDivision::active()
                ->whereHas('users', fn ($q) => $q->where('users.id', $user->id))
                ->orderBy('code')
                ->orderBy('name')
                ->get();
        });
    }

    public function hasAccessToDivision(?User $user, OperationalDivision $division): bool
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return false;
        }
        if ($this->isPersonnelAdmin($user)) {
            return true;
        }

        return $division->users()->where('users.id', $user->id)->exists();
    }

    public function isPersonnelAdmin(?User $user): bool
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return false;
        }
        if (method_exists($user, 'hasAnyRole')) {
            return $user->hasAnyRole(['tenant_admin']);
        }

        return ($user->user_type ?? '') === 'tenant_admin';
    }

    public function clearUserCache(?User $user = null): void
    {
        $user = $user ?? auth()->user();
        if ($user) {
            Cache::forget("user_{$user->id}_accessible_divisions");
        }
    }
}
