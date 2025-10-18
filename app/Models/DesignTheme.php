<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
// use Illuminate\Database\Eloquent\SoftDeletes; // Not used - table has no deleted_at column

class DesignTheme extends Model
{
    use HasFactory; // Removed SoftDeletes

    protected $fillable = [
        // 'tenant_id', // Not needed - each tenant has their own database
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

    // Removed tenant() relationship - not needed as each tenant has their own database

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

        // Generate basic CSS variables
        foreach ($colors as $name => $color) {
            if ($color) {
                $css .= "    --theme-{$name}: {$color};\n";
            }
        }

        $css .= "}\n\n";

        // Generate Filament-specific CSS overrides
        $css .= "/* Filament Theme Overrides */\n";

        if ($this->primary_color) {
            $css .= ".fi-color-custom { color: {$this->primary_color} !important; }\n";
            $css .= ".fi-btn-color-primary { background-color: {$this->primary_color} !important; }\n";
            $css .= ".fi-badge-color-primary { background-color: {$this->primary_color} !important; }\n";
        }

        if ($this->sidebar_color) {
            $css .= ".fi-sidebar { background-color: {$this->sidebar_color} !important; }\n";
            $css .= ".fi-sidebar-nav { background-color: {$this->sidebar_color} !important; }\n";
        }

        if ($this->header_color) {
            $css .= ".fi-topbar { background-color: {$this->header_color} !important; }\n";
        }

        if ($this->background_color) {
            $css .= "body { background-color: {$this->background_color} !important; }\n";
            $css .= ".fi-body { background-color: {$this->background_color} !important; }\n";
        }

        if ($this->text_color) {
            $css .= "body { color: {$this->text_color} !important; }\n";
        }

        if ($this->accent_color) {
            $css .= ".fi-link { color: {$this->accent_color} !important; }\n";
            $css .= "a { color: {$this->accent_color} !important; }\n";
        }

        if ($this->custom_css) {
            $css .= "\n/* Custom CSS */\n" . $this->custom_css . "\n";
        }

        return $css;
    }
}