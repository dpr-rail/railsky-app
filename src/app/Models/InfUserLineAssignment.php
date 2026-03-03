<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Infrastructure User Line Assignment Model
 *
 * Manages user access to specific infrastructure lines.
 * Users can have different roles per line (admin, inspector, editor, viewer).
 */
class InfUserLineAssignment extends Model
{
    use HasFactory;

    protected $table = 'inf_user_line_assignments';

    protected $fillable = [
        'user_id',
        'line_id',
        'role',
        'assigned_at',
        'assigned_by_id',
        'notes',
    ];

    protected $casts = [
        'assigned_at' => 'datetime',
    ];

    /**
     * Available roles for line access
     */
    const ROLE_ADMIN = 'admin';

    const ROLE_INSPECTOR = 'inspector';

    const ROLE_EDITOR = 'editor';

    const ROLE_VIEWER = 'viewer';

    const ROLES = [
        self::ROLE_ADMIN => 'Administrator',
        self::ROLE_INSPECTOR => 'Inspector',
        self::ROLE_EDITOR => 'Editor',
        self::ROLE_VIEWER => 'Viewer',
    ];

    // ========================================
    // Relationships
    // ========================================

    /**
     * Get the user this assignment belongs to.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the line this assignment belongs to.
     */
    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    /**
     * Get the user who made this assignment.
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by_id');
    }

    // ========================================
    // Scopes
    // ========================================

    /**
     * Scope to assignments for a specific user.
     */
    public function scopeForUser($query, $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope to assignments for a specific line.
     */
    public function scopeForLine($query, $lineId)
    {
        return $query->where('line_id', $lineId);
    }

    /**
     * Scope to assignments with a specific role.
     */
    public function scopeWithRole($query, $role)
    {
        return $query->where('role', $role);
    }

    /**
     * Scope to assignments with admin access.
     */
    public function scopeAdmins($query)
    {
        return $query->where('role', self::ROLE_ADMIN);
    }

    /**
     * Scope to assignments with write access (admin, editor).
     */
    public function scopeWithWriteAccess($query)
    {
        return $query->whereIn('role', [self::ROLE_ADMIN, self::ROLE_EDITOR]);
    }

    // ========================================
    // Accessors & Mutators
    // ========================================

    /**
     * Get the role label.
     */
    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    /**
     * Check if this assignment has admin access.
     */
    public function getIsAdminAttribute(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Check if this assignment has write access.
     */
    public function getCanWriteAttribute(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_EDITOR]);
    }

    /**
     * Check if this assignment has inspection access.
     */
    public function getCanInspectAttribute(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_INSPECTOR, self::ROLE_EDITOR]);
    }

    // ========================================
    // Methods
    // ========================================

    /**
     * Check if user has at least the specified role level.
     */
    public function hasRoleLevel(string $requiredRole): bool
    {
        $rolePriority = [
            self::ROLE_VIEWER => 1,
            self::ROLE_INSPECTOR => 2,
            self::ROLE_EDITOR => 3,
            self::ROLE_ADMIN => 4,
        ];

        $currentLevel = $rolePriority[$this->role] ?? 0;
        $requiredLevel = $rolePriority[$requiredRole] ?? 0;

        return $currentLevel >= $requiredLevel;
    }
}
