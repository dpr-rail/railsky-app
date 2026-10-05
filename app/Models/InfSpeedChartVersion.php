<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Infrastructure Speed Chart Version Model
 *
 * Represents a version of the speed chart (Geschwindigkeitsverzeichnis - VzG)
 * for a specific line and direction. The VzG is generated from infrastructure
 * elements and their attributes.
 */
class InfSpeedChartVersion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inf_speed_chart_versions';

    protected $fillable = [
        'line_id',
        'direction',
        'version_code',
        'valid_from',
        'valid_to',
        'status',
        'generated_data',
        'generated_at',
        'generated_by_id',
        'notes',
    ];

    protected $casts = [
        'valid_from' => 'date',
        'valid_to' => 'date',
        'generated_data' => 'array',
        'generated_at' => 'datetime',
    ];

    /**
     * Direction constants
     */
    const DIRECTION_ASCENDING = 'ascending';

    const DIRECTION_DESCENDING = 'descending';

    const DIRECTIONS = [
        self::DIRECTION_ASCENDING => 'Ascending',
        self::DIRECTION_DESCENDING => 'Descending',
    ];

    /**
     * Status constants
     */
    const STATUS_DRAFT = 'draft';

    const STATUS_ACTIVE = 'active';

    const STATUS_ARCHIVED = 'archived';

    const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_ACTIVE => 'Active',
        self::STATUS_ARCHIVED => 'Archived',
    ];

    // ========================================
    // Relationships
    // ========================================

    /**
     * Get the line this version belongs to.
     */
    public function line(): BelongsTo
    {
        return $this->belongsTo(InfLine::class, 'line_id');
    }

    /**
     * Get the user who generated this version.
     */
    public function generatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by_id');
    }

    // ========================================
    // Scopes
    // ========================================

    /**
     * Scope to active versions.
     */
    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Scope to versions for a specific line.
     */
    public function scopeForLine($query, $lineId)
    {
        return $query->where('line_id', $lineId);
    }

    /**
     * Scope to versions for a specific direction.
     */
    public function scopeForDirection($query, string $direction)
    {
        return $query->where('direction', $direction);
    }

    /**
     * Scope to currently valid versions.
     */
    public function scopeCurrentlyValid($query)
    {
        $today = now()->toDateString();

        return $query->where('valid_from', '<=', $today)
            ->where(function ($q) use ($today) {
                $q->whereNull('valid_to')
                    ->orWhere('valid_to', '>=', $today);
            });
    }

    // ========================================
    // Accessors & Mutators
    // ========================================

    /**
     * Get the direction label.
     */
    public function getDirectionLabelAttribute(): string
    {
        return self::DIRECTIONS[$this->direction] ?? $this->direction;
    }

    /**
     * Get the status label.
     */
    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    /**
     * Get the display name.
     */
    public function getDisplayNameAttribute(): string
    {
        return sprintf(
            '%s - %s - %s',
            $this->line?->code ?? 'Unknown',
            $this->direction_label,
            $this->version_code
        );
    }

    /**
     * Check if this version is currently active.
     */
    public function getIsCurrentlyActiveAttribute(): bool
    {
        if ($this->status !== self::STATUS_ACTIVE) {
            return false;
        }

        $today = now()->toDateString();

        if ($this->valid_from > $today) {
            return false;
        }

        if ($this->valid_to && $this->valid_to < $today) {
            return false;
        }

        return true;
    }

    /**
     * Check if generated data is available.
     */
    public function getHasGeneratedDataAttribute(): bool
    {
        return ! empty($this->generated_data);
    }

    // ========================================
    // Methods
    // ========================================

    /**
     * Generate the speed chart data from infrastructure elements.
     */
    public function generate(User $user): void
    {
        $elements = $this->line->elements()
            ->operational()
            ->validAt($this->valid_from)
            ->with(['elementType', 'attributeValues.attribute'])
            ->orderBy('km_from')
            ->get();

        // Build VzG data structure
        $vzgData = [
            'line_code' => $this->line->code,
            'line_name' => $this->line->name,
            'direction' => $this->direction,
            'valid_from' => $this->valid_from->format('Y-m-d'),
            'generated_at' => now()->toIso8601String(),
            'entries' => [],
        ];

        // Attributes critical for VzG logic (needed even if show_in_vzg is false)
        $criticalAttributeCodes = [
            'signal_type',          // Lf6/Lf7/Zs3 distinction
            'sign_type',            // Alternative name
            'signal_subtype',       // Alternative name
            'is_level_crossing',    // Lf7 BÜ detection
            'bu',                   // Lf7 BÜ detection
            'has_level_crossing',   // Lf7 BÜ detection
            'direction_validity',   // Direction filtering
            'end_point_validity',   // RailML SpeedSection.endPointValidity (immediate/afterPassing)
            'is_announcement',      // Announcement signal detection
            'is_immediate',         // Immediate speed change
            'is_temporary',         // Temporary restrictions (La)
            'activation',           // Speed change activation type
            'applies',              // Alternative name
            'length_m',             // Length of gradient section (to calculate end km)
        ];

        foreach ($elements as $element) {
            // Get attributes with show_in_vzg = true
            $vzgAttributes = $element->attributeValues()
                ->whereHas('attribute', function ($q) {
                    $q->where('show_in_vzg', true);
                })
                ->with('attribute')
                ->get();

            // Also get critical attributes for VzG logic
            $criticalAttributes = $element->attributeValues()
                ->whereHas('attribute', function ($q) use ($criticalAttributeCodes) {
                    $q->whereIn('attribute_code', $criticalAttributeCodes);
                })
                ->with('attribute')
                ->get();

            // Merge both collections
            $allAttributes = $vzgAttributes->merge($criticalAttributes)->unique('id');

            // gradient_change is special-cased — see SpeedChartPdfService::generateEntriesForLine(),
            // which this duplicates: its elements must still reach the gradient-zone
            // pre-computation even when show_in_vzg is false, so the zigzag markers on other
            // rows keep working; 'show_in_vzg' below lets that method suppress its own row.
            if (! $element->elementType->show_in_vzg && $element->elementType->code !== 'gradient_change') {
                continue;
            }

            $entry = [
                'km' => $element->km_from,
                'km_to' => $element->km_to,
                'element_code' => $element->code,
                'element_name' => $element->name,
                'element_type' => $element->elementType->name,
                'element_type_code' => $element->elementType->code,
                // Per-type admin override (Elementtypen-Verwaltung) — see
                // SpeedChartPdfService::generateEntriesForLine(), which this duplicates.
                'show_code' => $element->elementType->show_code,
                'show_name' => $element->elementType->show_name,
                'show_in_vzg' => $element->elementType->show_in_vzg,
                'attributes' => [],
            ];

            // Add all relevant attributes
            foreach ($allAttributes as $attrValue) {
                $entry['attributes'][$attrValue->attribute->attribute_code] = [
                    'label' => $attrValue->attribute->label,
                    'value' => $attrValue->getValue(),
                    'display_value' => $attrValue->display_value,
                ];
            }

            $vzgData['entries'][] = $entry;
        }

        // Sort entries by km
        usort($vzgData['entries'], function ($a, $b) {
            return $a['km'] <=> $b['km'];
        });

        $this->generated_data = $vzgData;
        $this->generated_at = now();
        $this->generated_by_id = $user->id;
        $this->save();
    }

    /**
     * Check if an element should be included in VzG based on its type.
     */
    protected function shouldIncludeInVzg(InfElement $element): bool
    {
        return $element->elementType->show_in_vzg;
    }

    /**
     * Activate this version.
     */
    public function activate(): void
    {
        // Deactivate other versions for the same line and direction
        self::where('line_id', $this->line_id)
            ->where('direction', $this->direction)
            ->where('id', '!=', $this->id)
            ->where('status', self::STATUS_ACTIVE)
            ->update(['status' => self::STATUS_ARCHIVED]);

        $this->status = self::STATUS_ACTIVE;
        $this->save();
    }

    /**
     * Archive this version.
     */
    public function archive(): void
    {
        $this->status = self::STATUS_ARCHIVED;
        $this->save();
    }

    /**
     * Create a new version based on this one.
     */
    public function createNewVersion(string $newVersionCode, \DateTimeInterface $validFrom): self
    {
        $newVersion = $this->replicate();
        $newVersion->version_code = $newVersionCode;
        $newVersion->valid_from = $validFrom;
        $newVersion->valid_to = null;
        $newVersion->status = self::STATUS_DRAFT;
        $newVersion->generated_data = null;
        $newVersion->generated_at = null;
        $newVersion->generated_by_id = null;
        $newVersion->save();

        return $newVersion;
    }
}
