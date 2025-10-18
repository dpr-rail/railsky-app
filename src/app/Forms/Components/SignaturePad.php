<?php

namespace App\Forms\Components;

use Filament\Forms\Components\Field;

class SignaturePad extends Field
{
    protected string $view = 'forms.components.signature-pad';

    protected string | \Closure | null $penColor = '#000000';

    protected int | \Closure | null $canvasHeight = 200;

    public function penColor(string | \Closure | null $color): static
    {
        $this->penColor = $color;
        return $this;
    }

    public function canvasHeight(int | \Closure | null $height): static
    {
        $this->canvasHeight = $height;
        return $this;
    }

    public function getPenColor(): string
    {
        return $this->evaluate($this->penColor);
    }

    public function getCanvasHeight(): int
    {
        return $this->evaluate($this->canvasHeight);
    }
}
