<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\Field;
use Illuminate\Support\Facades\Blade;

class PassportPhotoCrop extends Field
{
    protected string $view = 'filament.forms.components.passport-photo-crop';

    protected array|string|null $acceptedFileTypes = ['image/jpeg', 'image/png', 'application/pdf'];
    protected int $maxSize = 5120; // 5MB
    protected string $directory = 'passport-photos';

    public function acceptedFileTypes(array|string $types): static
    {
        $this->acceptedFileTypes = $types;
        return $this;
    }

    public function maxSize(int $size): static
    {
        $this->maxSize = $size;
        return $this;
    }

    public function directory(string $directory): static
    {
        $this->directory = $directory;
        return $this;
    }

    public function getAcceptedFileTypes(): array|string|null
    {
        return $this->acceptedFileTypes;
    }

    public function getMaxSize(): int
    {
        return $this->maxSize;
    }

    public function getDirectory(): string
    {
        return $this->directory;
    }
}