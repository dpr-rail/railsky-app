<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class SavedReport extends Model
{
    use SoftDeletes;

    /** Every type the designer offers; each is derived from the pivot result shape (see resources/js/reporting/chart.js). */
    public const CHART_TYPES = [
        'table',
        'bar', 'stacked_bar', 'bar_horizontal', 'stacked_bar_horizontal',
        'line', 'area', 'stacked_area',
        'pie', 'funnel', 'gauge', 'kpi',
        'scatter', 'radar', 'parallel', 'boxplot',
        'heatmap', 'calendar',
        'treemap', 'sunburst', 'sankey',
    ];

    /** Maximum pinned reports per user and module dashboard. */
    public const MAX_PINS = 6;

    public const VISIBILITIES = ['private', 'roles', 'all'];

    protected $fillable = [
        'user_id', 'name', 'description', 'dataset', 'definition', 'chart_type', 'visibility', 'shared_roles',
    ];

    protected function casts(): array
    {
        return ['definition' => 'array', 'shared_roles' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pinnedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_report_pins')->withPivot('sort_order')->withTimestamps();
    }

    /** Reports the user owns or that are shared with them (all / one of their roles). */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $roles = $user->getRoleNames()->all();

        return $query->where(function (Builder $q) use ($user, $roles) {
            $q->where('user_id', $user->id)->orWhere('visibility', 'all');

            // An empty role list must not produce an empty (= match-all) nested group.
            if ($roles !== []) {
                $q->orWhere(function (Builder $q) use ($roles) {
                    $q->where('visibility', 'roles')->where(function (Builder $q) use ($roles) {
                        foreach ($roles as $role) {
                            $q->orWhereJsonContains('shared_roles', $role);
                        }
                    });
                });
            }
        });
    }
}
