<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\InfPriceSheetVersion;
use App\Models\Settings;
use App\Services\PriceSheet\PriceSheetService;
use App\Services\ReservailSyncService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\HtmlString;

/**
 * Price sheet for the network usage conditions: preview of the current prices or of a published
 * version, optionally with tracked changes against a previous version, ready to copy/paste.
 * Module: Infrastructure — Feature: inf_timetable_management
 */
class PriceSheetPage extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_timetable_management';

    protected static ?string $navigationModule = 'infrastructure';

    /** Reached from Settings → Infrastructure → Pricing. */
    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 65;

    protected string $view = 'filament.admin.pages.price-sheet';

    /** 'draft' = currently configured prices, otherwise the id of a published version. */
    public string $source = 'draft';

    /** '' = no comparison, otherwise the id of the version to compare against. */
    public string $against = '';

    public string $format = 'html';

    public string $locale = 'de';

    public string $sheetTitle = '';

    public string $validFrom = '';

    public function mount(): void
    {
        $this->sheetTitle = __('railsky.infrastructure.pricing.price_sheet.title');
        $this->validFrom = now()->toDateString();
        $latest = InfPriceSheetVersion::orderByDesc('id')->first();
        $this->against = $latest ? (string) $latest->id : '';
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.pricing.price_sheet.label');
    }

    public function getTitle(): string
    {
        return __('railsky.infrastructure.pricing.price_sheet.title');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.infrastructure.pricing.navigation_group');
    }

    /**
     * @return array<string, string>
     */
    public function versionOptions(): array
    {
        return InfPriceSheetVersion::orderByDesc('id')->get()
            ->mapWithKeys(fn ($v) => [(string) $v->id => "#{$v->id} · {$v->title} · ".$v->valid_from->format('d.m.Y')])->all();
    }

    public function rendered(): string
    {
        $service = app(PriceSheetService::class);
        $against = $this->against !== '' ? InfPriceSheetVersion::find($this->against) : null;

        if ($this->source === 'draft') {
            return $service->renderDraft($this->sheetTitle, $this->validFrom, $this->format, $this->locale, $against);
        }

        $version = InfPriceSheetVersion::find($this->source);

        return $version ? $service->render($version, $this->format, $this->locale, $against && $against->id !== $version->id ? $against : null) : '';
    }

    public function renderedHtml(): HtmlString
    {
        // Markdown is shown as preformatted text, HTML as formatted output (both copyable).
        return new HtmlString($this->format === 'markdown'
            ? '<pre style="white-space:pre-wrap">'.e($this->rendered()).'</pre>'
            : $this->rendered());
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('publish')
                ->label(__('railsky.infrastructure.pricing.actions.publish'))->icon('heroicon-o-check-badge')
                ->requiresConfirmation()
                ->form([
                    Forms\Components\TextInput::make('title')->label(__('railsky.infrastructure.pricing.labels.name'))->required()->default(fn () => $this->sheetTitle),
                    Forms\Components\DatePicker::make('valid_from')->label(__('railsky.infrastructure.pricing.labels.valid_from'))->required()->default(fn () => $this->validFrom),
                ])
                ->action(function (array $data) {
                    $version = app(PriceSheetService::class)->publish($data['title'], $data['valid_from'], auth()->id());
                    $this->source = (string) $version->id;
                    Notification::make()->success()->title(__('railsky.infrastructure.pricing.messages.published'))->send();
                }),

            Actions\Action::make('sync')
                ->label(__('railsky.infrastructure.pricing.actions.send_to_reservail'))->icon('heroicon-o-arrow-up-tray')->color('gray')
                ->visible(fn () => $this->source !== 'draft')
                ->action(function () {
                    $version = InfPriceSheetVersion::find($this->source);
                    $ok = $version && app(ReservailSyncService::class)->syncPriceSheet($version, Settings::current());
                    Notification::make()->{$ok ? 'success' : 'danger'}()->title($ok ? __('railsky.infrastructure.pricing.messages.synced') : 'Reservail?')->send();
                }),
        ];
    }
}
