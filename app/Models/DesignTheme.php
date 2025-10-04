<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DesignTheme extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tenant_id',
        'name',
        'description',
        'primary_color',
        'secondary_color',
        'accent_color',
        'background_color',
        'text_color',
        'sidebar_color',
        'header_color',
        'logo_path',
        'favicon_path',
        'custom_css',
        'is_active',
        'is_default',
        'theme_type',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
    ];

    // Theme Types
    const THEME_TYPES = [
        'light' => 'Hell',
        'dark' => 'Dunkel',
        'auto' => 'Automatisch',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault($query)
    {
        return $query->where('is_default', true);
    }

    public function getColorPalette(): array
    {
        return [
            'primary' => $this->primary_color,
            'secondary' => $this->secondary_color,
            'accent' => $this->accent_color,
            'background' => $this->background_color,
            'text' => $this->text_color,
            'sidebar' => $this->sidebar_color,
            'header' => $this->header_color,
        ];
    }

    public function isLightTheme(): bool
    {
        return $this->theme_type === 'light';
    }

    public function isDarkTheme(): bool
    {
        return $this->theme_type === 'dark';
    }

    public function generateCssVariables(): string
    {
        $colors = $this->getColorPalette();
        $css = ":root {\n";

        foreach ($colors as $name => $color) {
            if ($color) {
                $css .= "    --color-{$name}: {$color};\n";
            }
        }

        $css .= "}\n";

        if ($this->custom_css) {
            $css .= "\n" . $this->custom_css;
        }

        return $css;
    }
}