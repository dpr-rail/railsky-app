<?php

namespace App\Forms\Components;

use Closure;
use Filament\Forms\Components\Field;

class SvgEditor extends Field
{
    protected string $view = 'filament.forms.components.svg-editor';

    protected int $canvasWidth = 400;

    protected int $canvasHeight = 300;

    protected bool $showTemplates = true;

    protected array|Closure $availableAttributes = [];

    public function canvasWidth(int $width): static
    {
        $this->canvasWidth = $width;

        return $this;
    }

    public function canvasHeight(int $height): static
    {
        $this->canvasHeight = $height;

        return $this;
    }

    public function showTemplates(bool $show = true): static
    {
        $this->showTemplates = $show;

        return $this;
    }

    /**
     * Set available attributes for placeholders.
     * Format: ['code' => 'Label', ...]
     */
    public function availableAttributes(array|Closure $attributes): static
    {
        $this->availableAttributes = $attributes;

        return $this;
    }

    public function getCanvasWidth(): int
    {
        return $this->canvasWidth;
    }

    public function getCanvasHeight(): int
    {
        return $this->canvasHeight;
    }

    public function getShowTemplates(): bool
    {
        return $this->showTemplates;
    }

    public function getAvailableAttributes(): array
    {
        return $this->evaluate($this->availableAttributes);
    }
}
