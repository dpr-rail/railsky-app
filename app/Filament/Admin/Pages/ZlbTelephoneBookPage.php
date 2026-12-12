<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasModuleAccess;
use App\Models\ZlbConfiguration;
use App\Models\ZlbTelephoneBook;
use App\Models\ZlbTelephoneEntry;
use App\Models\ZlbTelephoneEntryLog;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Fernsprechbuch Page — entry form for the örtlicher BfFdl (öBfFdl).
 * Chronological list with invalidation support.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbTelephoneBookPage extends Page
{
    use HasModuleAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_train_control';

    protected static ?string $navigationModule = 'infrastructure';

    protected static ?int $navigationSort = 20;

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return 'heroicon-o-phone';
    }

    protected string $view = 'filament.admin.pages.zlb-telephone-book-page';

    // ========================================
    // Livewire State
    // ========================================

    public ?int $selectedConfigurationId = null;

    public ?int $selectedStationConfigId = null;

    // Display / filter state
    public bool $showAllInvalidated = false;

    public ?string $filterFrom = null;

    public ?string $filterTo = null;

    // New entry form
    public bool $showEntryForm = false;

    public int $entryHour;

    public int $entryMinute;

    public string $messageText = '';       // Wortlaut des Gesprächs

    public string $conversationPartner = ''; // Abgabe durch

    public string $entryReceivedBy = '';   // Annahme durch (auto-filled with current user)

    // Invalidation
    public ?int $invalidatingEntryId = null;

    public string $invalidationReason = '';

    // ========================================
    // Lifecycle
    // ========================================

    public function mount(): void
    {
        $this->entryHour = now()->hour;
        $this->entryMinute = now()->minute;
        $this->entryReceivedBy = Auth::user()?->name ?? '';

        $configs = $this->getConfigurations();
        $activeLine = app(InfLineAccessService::class)->getActiveLine();

        // Prefer config matching the globally active line
        if ($activeLine) {
            $matching = $configs->firstWhere('inf_line_id', $activeLine->id);
            if ($matching) {
                $this->selectedConfigurationId = $matching->id;
            }
        }

        // Fall back to single config
        if (! $this->selectedConfigurationId && $configs->count() === 1) {
            $this->selectedConfigurationId = $configs->first()->id;
        }

        $this->autoSelectStaffedStation();
    }

    /**
     * Auto-select the staffed station if only one exists.
     * Multiple staffed stations require manual selection.
     */
    private function autoSelectStaffedStation(): void
    {
        $config = $this->getSelectedConfiguration();
        if (! $config) {
            return;
        }

        $staffed = $config->stationConfigs->filter(fn ($s) => $s->is_staffed);

        // Fall back to all stations when none are marked as staffed
        $stations = $staffed->isNotEmpty() ? $staffed : $config->stationConfigs;

        if ($stations->count() === 1) {
            $this->selectedStationConfigId = $stations->first()->id;
        }
    }

    // ========================================
    // Computed Properties
    // ========================================

    public function getConfigurations()
    {
        return ZlbConfiguration::active()
            ->with('stationConfigs.infElement')
            ->get();
    }

    public function getSelectedConfiguration(): ?ZlbConfiguration
    {
        return $this->selectedConfigurationId
            ? ZlbConfiguration::with('stationConfigs.infElement')->find($this->selectedConfigurationId)
            : null;
    }

    // ========================================
    // Actions
    // ========================================

    public function selectConfiguration(int $configId): void
    {
        $this->selectedConfigurationId = $configId;
        $this->selectedStationConfigId = null;
        $this->autoSelectStaffedStation();
    }

    public function selectStation(int $stationConfigId): void
    {
        $this->selectedStationConfigId = $stationConfigId;
    }

    /** Lazily create today's book on first entry — never create an empty book on load. */
    private function getOrCreateTodaysBook(): ZlbTelephoneBook
    {
        $book = ZlbTelephoneBook::where('zlb_configuration_id', $this->selectedConfigurationId)
            ->where('zlb_station_config_id', $this->selectedStationConfigId)
            ->where('date', today())
            ->first();

        if (! $book) {
            $book = ZlbTelephoneBook::create([
                'zlb_configuration_id' => $this->selectedConfigurationId,
                'zlb_station_config_id' => $this->selectedStationConfigId,
                'date' => today(),
                'obffdl_user_id' => Auth::id(),
                'started_at' => now(),
            ]);
        }

        return $book;
    }

    /** All entries for the selected station across all books, respecting display filters. */
    public function getDisplayEntries(): Collection
    {
        if (! $this->selectedStationConfigId) {
            return collect();
        }

        $query = ZlbTelephoneEntry::query()
            ->whereHas('telephoneBook', fn ($q) => $q->where('zlb_station_config_id', $this->selectedStationConfigId))
            ->with(['createdBy', 'invalidatedBy', 'telephoneBook']);

        if ($this->filterFrom) {
            $query->whereHas('telephoneBook', fn ($q) => $q->where('date', '>=', $this->filterFrom));
        }
        if ($this->filterTo) {
            $query->whereHas('telephoneBook', fn ($q) => $q->where('date', '<=', $this->filterTo));
        }

        if (! $this->showAllInvalidated) {
            $today = today()->toDateString();
            $query->where(function ($q) use ($today) {
                $q->where('status', 'valid')
                    ->orWhere(function ($q2) use ($today) {
                        $q2->where('status', 'invalidated')
                            ->whereHas('telephoneBook', fn ($q3) => $q3->where('date', $today));
                    });
            });
        }

        return $query->orderBy('id', 'asc')->get();
    }

    public function toggleInvalidated(): void
    {
        $this->showAllInvalidated = ! $this->showAllInvalidated;
    }

    public function applyDateFilter(): void
    {
        // Triggered by wire:change on date inputs; state already updated by wire:model
    }

    public function clearDateFilter(): void
    {
        $this->filterFrom = null;
        $this->filterTo = null;
    }

    public function openEntryForm(): void
    {
        $this->entryHour = now()->hour;
        $this->entryMinute = now()->minute;
        $this->messageText = '';
        $this->conversationPartner = '';
        $this->entryReceivedBy = Auth::user()?->name ?? '';
        $this->showEntryForm = true;
    }

    public function saveEntry(): void
    {
        $this->validate([
            'entryHour' => 'required|integer|between:0,23',
            'entryMinute' => 'required|integer|between:0,59',
            'messageText' => 'required|string|max:1000',
            'conversationPartner' => 'required|string|max:100',
            'entryReceivedBy' => 'required|string|max:100',
        ]);

        if (! $this->selectedConfigurationId || ! $this->selectedStationConfigId) {
            return;
        }

        $book = $this->getOrCreateTodaysBook();

        $entry = ZlbTelephoneEntry::create([
            'zlb_telephone_book_id' => $book->id,
            'sequence_number' => $book->getNextSequenceNumber(),
            'time_hour' => $this->entryHour,
            'time_minute' => $this->entryMinute,
            'message_text' => $this->messageText,
            'conversation_partner' => $this->conversationPartner,
            'message_type' => 'sonstige',
            'notes' => $this->entryReceivedBy,
            'status' => 'valid',
            'created_by_user_id' => Auth::id(),
            'created_at' => now(),
        ]);

        ZlbTelephoneEntryLog::create([
            'zlb_telephone_entry_id' => $entry->id,
            'action' => 'created',
            'action_by_user_id' => Auth::id(),
            'action_at' => now(),
        ]);

        $this->showEntryForm = false;

        Notification::make()
            ->success()
            ->title(__('railsky.zlb.messages.telephone_entry_saved'))
            ->send();
    }

    public function startInvalidation(int $entryId): void
    {
        $this->invalidatingEntryId = $entryId;
        $this->invalidationReason = '';
    }

    public function confirmInvalidation(): void
    {
        $this->validate([
            'invalidationReason' => 'required|string|min:5|max:500',
        ]);

        $entry = ZlbTelephoneEntry::find($this->invalidatingEntryId);
        if (! $entry || $entry->isInvalidated()) {
            $this->invalidatingEntryId = null;

            return;
        }

        $entry->invalidate(Auth::user(), $this->invalidationReason);

        $this->invalidatingEntryId = null;
        $this->invalidationReason = '';

        Notification::make()
            ->warning()
            ->title(__('railsky.zlb.messages.entry_invalidated'))
            ->send();
    }

    public function cancelInvalidation(): void
    {
        $this->invalidatingEntryId = null;
        $this->invalidationReason = '';
    }

    // ========================================
    // Navigation
    // ========================================

    public static function getNavigationLabel(): string
    {
        return __('railsky.zlb.pages.telephone_book.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.zlb');
    }

    public function getTitle(): string
    {
        return __('railsky.zlb.pages.telephone_book.title');
    }
}
