<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use Filament\Pages\Page;

class SvgEditorPage extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'svg-editor';

    protected string $view = 'filament.admin.pages.svg-editor-page';

    public ?string $modelClass = null;

    public ?int $recordId = null;

    public ?string $fieldName = null;

    public ?string $svgContent = null;

    public ?string $returnUrl = null;

    public int $canvasWidth = 500;

    public int $canvasHeight = 400;

    public function mount(): void
    {
        $this->modelClass = request()->query('model');
        $this->recordId = (int) request()->query('record');
        $this->fieldName = request()->query('field');
        $this->returnUrl = request()->query('return');

        if ($this->modelClass && $this->recordId && $this->fieldName) {
            $record = $this->modelClass::find($this->recordId);
            if ($record) {
                $this->svgContent = $record->{$this->fieldName} ?? '';
            }
        }
    }

    public function getTitle(): string
    {
        return __('SVG-Editor');
    }

    public function save(): void
    {
        if ($this->modelClass && $this->recordId && $this->fieldName) {
            $record = $this->modelClass::find($this->recordId);
            if ($record) {
                $record->{$this->fieldName} = $this->svgContent;
                $record->save();
            }
        }

        $this->redirect($this->returnUrl ?? '/');
    }

    public function cancel(): void
    {
        $this->redirect($this->returnUrl ?? '/');
    }
}
