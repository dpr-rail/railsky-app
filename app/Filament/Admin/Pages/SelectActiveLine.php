<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfLine;
use App\Services\InfLineAccessService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Http\Request;

class SelectActiveLine extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = null;

    protected static ?string $requiredFeature = null;

    protected static ?string $slug = 'select-active-line/{lineId?}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.admin.pages.select-active-line';

    public ?int $activeLineId = null;

    public function getTitle(): string
    {
        return __('railsky.pages.user_profile.active_line');
    }

    public function mount(Request $request, ?int $lineId = null): void
    {
        // If lineId is provided via URL, directly set it as active
        if ($lineId) {
            $this->setLineAndRedirect($lineId);

            return;
        }

        $lineAccessService = app(InfLineAccessService::class);
        $activeLine = $lineAccessService->getActiveLine();
        $this->activeLineId = $activeLine?->id;
    }

    protected function setLineAndRedirect(int $lineId): void
    {
        $line = InfLine::find($lineId);

        if (! $line) {
            Notification::make()
                ->danger()
                ->title(__('railsky.messages.operation_failed'))
                ->body(__('railsky.infrastructure.errors.line_not_found'))
                ->send();

            $this->redirect('/');

            return;
        }

        $lineAccessService = app(InfLineAccessService::class);

        if ($lineAccessService->setActiveLine($line)) {
            Notification::make()
                ->success()
                ->title(__('railsky.infrastructure.line_switcher.line_changed'))
                ->body($line->code.' - '.$line->name)
                ->send();
        }

        $this->redirect('/');
    }

    public function getAccessibleLines()
    {
        $lineAccessService = app(InfLineAccessService::class);

        return $lineAccessService->getAccessibleLines();
    }

    public function selectLine(int $lineId): void
    {
        $line = InfLine::find($lineId);

        if (! $line) {
            Notification::make()
                ->danger()
                ->title(__('railsky.messages.operation_failed'))
                ->body(__('railsky.infrastructure.errors.line_not_found'))
                ->send();

            return;
        }

        $lineAccessService = app(InfLineAccessService::class);

        if ($lineAccessService->setActiveLine($line)) {
            $this->activeLineId = $line->id;

            Notification::make()
                ->success()
                ->title(__('railsky.infrastructure.line_switcher.line_changed'))
                ->body($line->code.' - '.$line->name)
                ->send();

            $this->redirect('/');
        }
    }
}
