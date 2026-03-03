<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\ZlbConfiguration;
use App\Models\ZlbTelephoneBook;
use App\Models\ZlbTelephoneEntry;
use App\Models\ZlbTelephoneEntryLog;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

/**
 * Fernsprechbuch Page — entry form for the örtlicher BfFdl (öBfFdl).
 * Chronological list with invalidation support.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbTelephoneBookPage extends Page
{
    use HasSubscriptionAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_train_control';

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

    public ?int $selectedBookId = null;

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

        if ($configs->count() === 1) {
            $this->selectedConfigurationId = $configs->first()->id;
        } elseif ($configs->count() > 1) {
            $activeLine = app(InfLineAccessService::class)->getActiveLine();
            if ($activeLine) {
                $matching = $configs->firstWhere('inf_line_id', $activeLine->id);
                if ($matching) {
                    $this->selectedConfigurationId = $matching->id;
                }
            }
        }

        // Auto-select single staffed station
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
        if ($staffed->count() === 1) {
            $this->selectedStationConfigId = $staffed->first()->id;
            $this->loadOrCreateTodaysBook();
        }
    }

    // ========================================
    // Computed Properties
    // ========================================

    public function getConfigurations()
    {
        return ZlbConfiguration::active()
            ->where('tenant_id', tenancy()->tenant->id)
            ->with('stationConfigs.infElement')
            ->get();
    }

    public function getSelectedConfiguration(): ?ZlbConfiguration
    {
        return $this->selectedConfigurationId
            ? ZlbConfiguration::with('stationConfigs.infElement')->find($this->selectedConfigurationId)
            : null;
    }

    public function getSelectedBook(): ?ZlbTelephoneBook
    {
        if (! $this->selectedBookId) {
            return null;
        }

        return ZlbTelephoneBook::with([
            'entries.createdBy',
            'entries.invalidatedBy',
            'stationConfig.infElement',
        ])->find($this->selectedBookId);
    }

    // ========================================
    // Actions
    // ========================================

    public function selectConfiguration(int $configId): void
    {
        $this->selectedConfigurationId = $configId;
        $this->selectedStationConfigId = null;
        $this->selectedBookId = null;
        $this->autoSelectStaffedStation();
    }

    public function selectStation(int $stationConfigId): void
    {
        $this->selectedStationConfigId = $stationConfigId;
        $this->loadOrCreateTodaysBook();
    }

    public function loadOrCreateTodaysBook(): void
    {
        if (! $this->selectedConfigurationId || ! $this->selectedStationConfigId) {
            return;
        }

        $book = ZlbTelephoneBook::where('zlb_configuration_id', $this->selectedConfigurationId)
            ->where('zlb_station_config_id', $this->selectedStationConfigId)
            ->where('date', today())
            ->where('tenant_id', tenancy()->tenant->id)
            ->first();

        if (! $book) {
            $book = ZlbTelephoneBook::create([
                'tenant_id' => tenancy()->tenant->id,
                'zlb_configuration_id' => $this->selectedConfigurationId,
                'zlb_station_config_id' => $this->selectedStationConfigId,
                'date' => today(),
                'obffdl_user_id' => Auth::id(),
                'started_at' => now(),
            ]);
        }

        $this->selectedBookId = $book->id;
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

        $book = $this->getSelectedBook();
        if (! $book) {
            return;
        }

        $entry = ZlbTelephoneEntry::create([
            'zlb_telephone_book_id' => $book->id,
            'sequence_number' => $book->getNextSequenceNumber(),
            'time_hour' => $this->entryHour,
            'time_minute' => $this->entryMinute,
            'message_text' => $this->messageText,
            'conversation_partner' => $this->conversationPartner,
            'message_type' => 'gespräch',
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
}
