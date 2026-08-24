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
     * Session value marking an explicit "Alle Betriebsteile" choice — distinct
     * from the session key being entirely absent, which instead auto-selects
     * the user's first accessible division (see getActiveDivision()). Not a
     * valid OperationalDivision id, so it can share the same session key.
     */
    const ALL_DIVISIONS_SENTINEL = 'all';

    const CACHE_TTL = 300;

    public function getActiveDivision(?User $user = null): ?OperationalDivision
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return null;
        }

        $activeId = Session::get(self::SESSION_KEY_ACTIVE_DIVISION);

        if ($activeId === self::ALL_DIVISIONS_SENTINEL) {
            return null;
        }

        if ($activeId) {
            $division = OperationalDivision::find($activeId);
            if ($division && $this->hasAccessToDivision($user, $division)) {
                return $division;
            }
        }

        $first = $this->getAccessibleDivisions($user)->first();
        if ($first) {
            $this->setActiveDivision($first);

            return $first;
        }

        return null;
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
     * Explicitly lift the division scope ("Alle Betriebsteile"), showing
     * every division the user has access to. Persists that choice, unlike
     * clearActiveDivision() below, which forgets it entirely and so falls
     * back to auto-selecting the first accessible division on next read.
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
