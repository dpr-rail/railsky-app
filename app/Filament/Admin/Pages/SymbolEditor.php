<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\InfSymbolLibrary;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Livewire\Attributes\On;

class SymbolEditor extends Page
{
    use HasSubscriptionAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = null;

    protected string $view = 'filament.admin.pages.symbol-editor';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'symbol-editor';

    public ?int $symbolId = null;

    public ?InfSymbolLibrary $symbol = null;

    public string $symbolCode = '';

    public string $symbolNameDe = '';

    public string $symbolNameEn = '';

    public string $symbolCategory = 'sign';

    public ?string $symbolSubcategory = null;

    public ?string $linearPart = null;

    public string $svgContent = '';

    public float $anchorXPercent = 50;

    public float $anchorYPercent = 100;

    public ?float $valueXPercent = null;

    public ?float $valueYPercent = null;

    public function mount(): void
    {
        $symbolId = request()->query('symbol');

        if ($symbolId) {
            $this->symbolId = (int) $symbolId;
            $this->symbol = InfSymbolLibrary::find($this->symbolId);

            if ($this->symbol) {
                $this->symbolCode = $this->symbol->code;
                $this->symbolNameDe = $this->symbol->name_de;
                $this->symbolNameEn = $this->symbol->name_en ?? '';
                $this->symbolCategory = $this->symbol->category;
                $this->symbolSubcategory = $this->symbol->subcategory;
                $this->linearPart = $this->symbol->linear_part;
                $this->svgContent = $this->symbol->svg_content;
                $this->anchorXPercent = (float) $this->symbol->anchor_x_percent;
                $this->anchorYPercent = (float) $this->symbol->anchor_y_percent;
                $this->valueXPercent = $this->symbol->value_x_percent ? (float) $this->symbol->value_x_percent : null;
                $this->valueYPercent = $this->symbol->value_y_percent ? (float) $this->symbol->value_y_percent : null;
            }
        }
    }

    public static function getNavigationLabel(): string
    {
        return __('railsky.infrastructure.pages.symbol_editor');
    }

    public function getTitle(): string
    {
        return $this->symbol
            ? __('railsky.infrastructure.pages.edit_symbol').': '.$this->symbol->name_de
            : __('railsky.infrastructure.pages.new_symbol');
    }

    public function getSubheading(): ?string
    {
        return __('railsky.infrastructure.pages.symbol_editor_description');
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('back')
                ->label(__('railsky.actions.back_to_list'))
                ->icon('heroicon-o-arrow-left')
                ->url(fn () => route('filament.admin.resources.inf-symbol-libraries.index'))
                ->color('gray'),
        ];
    }

    public function getCategories(): array
    {
        return InfSymbolLibrary::getCategories();
    }

    public function getLinearParts(): array
    {
        return [
            'start' => __('railsky.infrastructure.symbol.linear_start'),
            'middle' => __('railsky.infrastructure.symbol.linear_middle'),
            'end' => __('railsky.infrastructure.symbol.linear_end'),
        ];
    }

    #[On('save-symbol')]
    public function saveSymbol(string $svgContent, array $metadata): void
    {
        $this->validate([
            'symbolCode' => 'required|string|max:100',
            'symbolNameDe' => 'required|string|max:255',
            'symbolCategory' => 'required|string|max:50',
        ]);

        $data = [
            'code' => $this->symbolCode,
            'name_de' => $this->symbolNameDe,
            'name_en' => $this->symbolNameEn ?: null,
            'category' => $this->symbolCategory,
            'subcategory' => $this->symbolSubcategory,
            'linear_part' => $this->linearPart,
            'svg_content' => $svgContent,
            'viewbox_width' => $metadata['viewboxWidth'] ?? 100,
            'viewbox_height' => $metadata['viewboxHeight'] ?? 100,
            'anchor_x_percent' => $this->anchorXPercent,
            'anchor_y_percent' => $this->anchorYPercent,
            'value_x_percent' => $this->valueXPercent,
            'value_y_percent' => $this->valueYPercent,
            'is_system_symbol' => false,
            'is_active' => true,
        ];

        if ($this->symbol) {
            // Don't allow editing system symbols
            if ($this->symbol->is_system_symbol) {
                Notification::make()
                    ->danger()
                    ->title(__('railsky.infrastructure.symbol.cannot_edit_system'))
                    ->send();

                return;
            }

            $this->symbol->update($data);
            $message = __('railsky.infrastructure.symbol.updated');
        } else {
            // Check unique code
            if (InfSymbolLibrary::where('code', $this->symbolCode)->exists()) {
                Notification::make()
                    ->danger()
                    ->title(__('railsky.infrastructure.symbol.code_exists'))
                    ->send();

                return;
            }

            $this->symbol = InfSymbolLibrary::create($data);
            $this->symbolId = $this->symbol->id;
            $message = __('railsky.infrastructure.symbol.created');
        }

        Notification::make()
            ->success()
            ->title($message)
            ->send();
    }
}
