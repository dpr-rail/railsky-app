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

    const CACHE_TTL = 300;

    public function getActiveDivision(?User $user = null): ?OperationalDivision
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return null;
        }

        $activeId = Session::get(self::SESSION_KEY_ACTIVE_DIVISION);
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
            return $user->hasAnyRole(['tenant_admin', 'super_admin']);
        }

        return in_array($user->user_type ?? '', ['tenant_admin', 'super_admin']);
    }

    public function clearUserCache(?User $user = null): void
    {
        $user = $user ?? auth()->user();
        if ($user) {
            Cache::forget("user_{$user->id}_accessible_divisions");
        }
    }
}
