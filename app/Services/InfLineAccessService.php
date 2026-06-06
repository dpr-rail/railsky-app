<?php

namespace App\Services;

use App\Models\InfLine;
use App\Models\InfUserLineAssignment;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;

/**
 * Service for managing infrastructure line access control.
 *
 * This service handles:
 * - User-to-line assignments
 * - Active line selection (stored in session)
 * - Access level checks (admin, editor, inspector, viewer)
 */
class InfLineAccessService
{
    /**
     * Session key for storing the active line ID.
     */
    const SESSION_KEY_ACTIVE_LINE = 'active_inf_line_id';

    /**
     * Cache TTL for user line access (in seconds).
     */
    const CACHE_TTL = 300; // 5 minutes

    /**
     * Get the currently active line for the user.
     */
    public function getActiveLine(?User $user = null): ?InfLine
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return null;
        }

        $activeLineId = Session::get(self::SESSION_KEY_ACTIVE_LINE);

        if ($activeLineId) {
            $line = InfLine::find($activeLineId);

            // Verify user still has access to this line
            if ($line && $this->hasAccessToLine($user, $line)) {
                return $line;
            }
        }

        // Fallback to first accessible line
        $firstLine = $this->getAccessibleLines($user)->first();

        if ($firstLine) {
            $this->setActiveLine($firstLine);

            return $firstLine;
        }

        return null;
    }

    /**
     * Set the active line for the current session.
     */
    public function setActiveLine(InfLine $line, ?User $user = null): bool
    {
        $user = $user ?? auth()->user();

        if (! $user || ! $this->hasAccessToLine($user, $line)) {
            return false;
        }

        Session::put(self::SESSION_KEY_ACTIVE_LINE, $line->id);

        return true;
    }

    /**
     * Clear the active line selection.
     */
    public function clearActiveLine(): void
    {
        Session::forget(self::SESSION_KEY_ACTIVE_LINE);
    }

    /**
     * Get all lines the user has access to.
     */
    public function getAccessibleLines(?User $user = null): Collection
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return collect();
        }

        $isAdmin = $this->isInfrastructureAdmin($user);
        $cacheKey = $isAdmin
            ? 'inf_lines_all_active'
            : "user_{$user->id}_accessible_lines";

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($user, $isAdmin) {
            if ($isAdmin) {
                return InfLine::active()->orderBy('code')->get();
            }

            // Get lines through assignments
            return InfLine::active()
                ->whereHas('userAssignments', function ($query) use ($user) {
                    $query->where('user_id', $user->id);
                })
                ->orderBy('code')
                ->get();
        });
    }

    /**
     * Check if a user has access to a specific line.
     */
    public function hasAccessToLine(?User $user, InfLine $line): bool
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return false;
        }

        // Infrastructure admins have access to all lines
        if ($this->isInfrastructureAdmin($user)) {
            return true;
        }

        return InfUserLineAssignment::where('user_id', $user->id)
            ->where('line_id', $line->id)
            ->exists();
    }

    /**
     * Get the user's role for a specific line.
     */
    public function getUserRole(?User $user, InfLine $line): ?string
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return null;
        }

        // Infrastructure admins are always admins
        if ($this->isInfrastructureAdmin($user)) {
            return InfUserLineAssignment::ROLE_ADMIN;
        }

        $assignment = InfUserLineAssignment::where('user_id', $user->id)
            ->where('line_id', $line->id)
            ->first();

        return $assignment?->role;
    }

    /**
     * Check if user can write to the line (admin or editor).
     */
    public function canWrite(?User $user, InfLine $line): bool
    {
        $role = $this->getUserRole($user, $line);

        return in_array($role, [
            InfUserLineAssignment::ROLE_ADMIN,
            InfUserLineAssignment::ROLE_EDITOR,
        ]);
    }

    /**
     * Check if user can inspect on the line (admin, editor, or inspector).
     */
    public function canInspect(?User $user, InfLine $line): bool
    {
        $role = $this->getUserRole($user, $line);

        return in_array($role, [
            InfUserLineAssignment::ROLE_ADMIN,
            InfUserLineAssignment::ROLE_EDITOR,
            InfUserLineAssignment::ROLE_INSPECTOR,
        ]);
    }

    /**
     * Check if user is an infrastructure admin.
     */
    public function isInfrastructureAdmin(?User $user): bool
    {
        $user = $user ?? auth()->user();

        if (! $user) {
            return false;
        }

        // tenant_admin and super_admin always have full access
        if (in_array($user->user_type, ['tenant_admin', 'super_admin'])) {
            return true;
        }

        // Spatie role check for regular users
        if (method_exists($user, 'hasRole')) {
            return $user->hasRole('infrastructure_admin');
        }

        return false;
    }

    /**
     * Assign a user to a line with a specific role.
     */
    public function assignUserToLine(User $user, InfLine $line, string $role, ?User $assignedBy = null): InfUserLineAssignment
    {
        return InfUserLineAssignment::updateOrCreate(
            [
                'user_id' => $user->id,
                'line_id' => $line->id,
            ],
            [
                'role' => $role,
                'assigned_at' => now(),
                'assigned_by_id' => $assignedBy?->id ?? auth()->id(),
            ]
        );
    }

    /**
     * Remove a user's assignment from a line.
     */
    public function removeUserFromLine(User $user, InfLine $line): bool
    {
        return InfUserLineAssignment::where('user_id', $user->id)
            ->where('line_id', $line->id)
            ->delete() > 0;
    }

    /**
     * Get all users assigned to a line.
     */
    public function getLineUsers(InfLine $line): Collection
    {
        return User::whereHas('infLineAssignments', function ($query) use ($line) {
            $query->where('line_id', $line->id);
        })->get();
    }

    /**
     * Clear the user's line access cache.
     */
    public function clearUserCache(?User $user = null): void
    {
        $user = $user ?? auth()->user();

        if ($user) {
            Cache::forget("user_{$user->id}_accessible_lines");
        }
    }

    /**
     * Get lines as options for select fields.
     */
    public function getLineOptions(?User $user = null): array
    {
        return $this->getAccessibleLines($user)
            ->mapWithKeys(fn (InfLine $line) => [$line->id => "{$line->code} - {$line->name}"])
            ->toArray();
    }
}
