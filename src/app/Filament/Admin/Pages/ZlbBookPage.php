<?php

namespace App\Filament\Admin\Pages;

use App\Filament\Concerns\HasSubscriptionAccess;
use App\Models\ZlbBook;
use App\Models\ZlbConfiguration;
use App\Models\ZlbEntry;
use App\Models\ZlbEntryMessage;
use App\Models\ZlbRemark;
use App\Models\ZlbSectionLock;
use App\Models\ZlbSectionLockLog;
use App\Services\InfLineAccessService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;

/**
 * Main operative page for the Zugleiter — Zugmeldebuch.
 * Shows a real-time interactive train control book with triple-row structure.
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbBookPage extends Page
{
    use HasSubscriptionAccess;

    protected static ?string $requiredModule = 'infrastructure_module';

    protected static ?string $requiredFeature = 'inf_train_control';

    protected static ?int $navigationSort = 10;

    public static function getNavigationIcon(): string|BackedEnum|null
    {
        return 'heroicon-o-table-cells';
    }

    protected string $view = 'filament.admin.pages.zlb-book-page';

    // ========================================
    // Livewire State
    // ========================================

    public ?int $selectedConfigurationId = null;

    public ?int $selectedBookId = null;

    // --- Route selection (interactive train creation) ---
    public bool $selectingRoute = false;

    public ?int $newStartStationId = null;

    public ?int $newEndStationId = null;

    public string $newTrainNumber = '';

    public bool $showNewTrainForm = false;  // shows the train-number modal once start+end are chosen

    // --- ZLM type selection (for sonstige Zuglaufmeldungen from InfZuglaufmeldungType) ---
    public ?int $zlmTypeId = null;

    // --- Multi-section Fe: target station (user selects range start→target) ---
    public ?int $messageToStationConfigId = null;

    // --- Modal states ---
    public bool $showMessageModal = false;

    public bool $showCommandModal = false;

    public bool $showLockModal = false;

    public bool $showRemarkModal = false;

    // --- Active entry/station context ---
    public ?int $activeEntryId = null;

    public ?int $activeStationConfigId = null;

    public string $activeMessageType = 'Fe';

    // --- Message modal fields ---
    public int $messageHour;

    public int $messageMinute;

    public string $messageNotes = '';

    public string $messageArt = '';       // For 'sonstige' type: free-text Meldungsart

    public string $activeTrackCode = ''; // Optional track selection for multi-track stations

    // --- Section lock form ---
    public string $lockType = 'Ereignis';

    public string $lockReasonText = '';

    public bool $lockRequiresElevated = false;

    // --- Remark form ---
    public string $remarkText = '';

    // --- ZLB-Befehl (delegated to ZlbCommandModal component) ---
    public ?int $commandEntryId = null;

    // ========================================
    // Computed Properties (via getters)
    // ========================================

    public function getConfigurations()
    {
        return ZlbConfiguration::active()
            ->where('tenant_id', tenancy()->tenant->id)
            ->with('infLine')
            ->get();
    }

    public function getSelectedConfiguration(): ?ZlbConfiguration
    {
        if (! $this->selectedConfigurationId) {
            return null;
        }

        return ZlbConfiguration::with('stationConfigs.infElement')
            ->find($this->selectedConfigurationId);
    }

    public function getSelectedBook(): ?ZlbBook
    {
        if (! $this->selectedBookId) {
            return null;
        }

        return ZlbBook::with([
            'entries.messages',
            'entries.ril408Entries',
            'entries.remarks',
            'sectionLocks.stationConfig',
            'zugleiter',
        ])->find($this->selectedBookId);
    }

    // ========================================
    // Lifecycle
    // ========================================

    public function mount(): void
    {
        $this->messageHour = now()->hour;
        $this->messageMinute = now()->minute;

        $configs = $this->getConfigurations();

        if ($configs->count() === 1) {
            $this->selectedConfigurationId = $configs->first()->id;
            $this->loadOrCreateTodaysBook();
        } elseif ($configs->count() > 1) {
            $activeLine = app(InfLineAccessService::class)->getActiveLine();
            if ($activeLine) {
                $matching = $configs->firstWhere('inf_line_id', $activeLine->id);
                if ($matching) {
                    $this->selectedConfigurationId = $matching->id;
                    $this->loadOrCreateTodaysBook();
                }
            }
        }
    }

    // ========================================
    // Configuration / Book Actions
    // ========================================

    public function selectConfiguration(int $configId): void
    {
        $this->selectedConfigurationId = $configId;
        $this->selectedBookId = null;
        $this->cancelRouteSelection();
        $this->loadOrCreateTodaysBook();
    }

    public function loadOrCreateTodaysBook(): void
    {
        $config = $this->getSelectedConfiguration();
        if (! $config) {
            return;
        }

        $book = ZlbBook::where('zlb_configuration_id', $config->id)
            ->where('date', today())
            ->where('tenant_id', tenancy()->tenant->id)
            ->first();

        if (! $book) {
            $book = ZlbBook::create([
                'tenant_id' => tenancy()->tenant->id,
                'zlb_configuration_id' => $config->id,
                'date' => today(),
                'zugleiter_user_id' => Auth::id(),
                'started_at' => now(),
                'status' => 'open',
            ]);
        }

        $this->selectedBookId = $book->id;
    }

    // ========================================
    // Interactive Route Selection
    // ========================================

    /** Enter interactive route-selection mode — header stations become clickable. */
    public function enterRouteSelection(): void
    {
        $this->selectingRoute = true;
        $this->newStartStationId = null;
        $this->newEndStationId = null;
        $this->newTrainNumber = '';
        $this->showNewTrainForm = false;
    }

    /** Cancel route selection and reset all related state. */
    public function cancelRouteSelection(): void
    {
        $this->selectingRoute = false;
        $this->newStartStationId = null;
        $this->newEndStationId = null;
        $this->newTrainNumber = '';
        $this->showNewTrainForm = false;
    }

    /**
     * Handle click on a station header during route selection.
     * 1st click → sets start station (blue highlight).
     * 2nd click (different station) → sets end station, opens train-number modal.
     * 2nd click (same station) → deselects start (cycle).
     */
    public function clickStation(int $stationId): void
    {
        if (! $this->selectingRoute) {
            return;
        }

        if ($this->newStartStationId === null) {
            // First click: select start station
            $this->newStartStationId = $stationId;

            return;
        }

        if ($this->newStartStationId === $stationId) {
            // Clicked the already-selected start → deselect
            $this->newStartStationId = null;

            return;
        }

        // Second click on a different station → select end, open modal
        $this->newEndStationId = $stationId;
        $this->showNewTrainForm = true;
    }

    /** Save the new train entry (called from train-number modal). */
    public function addNewTrain(): void
    {
        $this->validate([
            'newTrainNumber' => 'required|string|max:20',
        ]);

        $book = $this->getSelectedBook();
        if (! $book) {
            return;
        }

        // Derive direction from station sort order.
        // Works for both ascending (A=1…D=4) and descending (A=10…D=1) sort_order configs
        // by comparing relative to the line's own orientation (is_start_station→is_end_station).
        $config = $this->getSelectedConfiguration();
        $stations = $config->stationConfigs->sortBy('sort_order')->values();

        $lineStart = $stations->firstWhere('is_start_station', true);
        $lineEnd = $stations->firstWhere('is_end_station', true);
        $lineStartSo = $lineStart?->sort_order ?? 0;
        $lineEndSo = $lineEnd?->sort_order ?? 999;

        $startSo = $stations->firstWhere('id', $this->newStartStationId)?->sort_order ?? $lineStartSo;
        $endSo = $stations->firstWhere('id', $this->newEndStationId)?->sort_order ?? $lineEndSo;

        // Outbound = same direction as the line (lineStart→lineEnd)
        $lineDir = $lineEndSo - $lineStartSo;   // positive if ascending, negative if descending
        $trainDir = $endSo - $startSo;
        $direction = ($lineDir !== 0 && $trainDir !== 0 && ($lineDir * $trainDir > 0))
            ? 'outbound'
            : 'inbound';

        $trainNumber = trim($this->newTrainNumber);

        ZlbEntry::create([
            'zlb_book_id' => $book->id,
            'sequence_number' => $book->getNextSequenceNumber(),
            'train_number' => $trainNumber,
            'direction' => $direction,
            'start_station_config_id' => $this->newStartStationId,
            'end_station_config_id' => $this->newEndStationId,
            'entry_type' => 'regular',
        ]);

        $this->cancelRouteSelection();

        Notification::make()
            ->success()
            ->title(__('railsky.zlb.messages.train_added', ['number' => $trainNumber]))
            ->send();
    }

    // ========================================
    // Message Modal
    // ========================================

    public function openMessageModal(int $entryId, int $stationConfigId, string $type, string $trackCode = ''): void
    {
        $this->activeEntryId = $entryId;
        $this->activeStationConfigId = $stationConfigId;
        $this->activeMessageType = $type;
        $this->messageHour = now()->hour;
        $this->messageMinute = now()->minute;
        $this->messageNotes = '';
        $this->messageArt = '';
        $this->activeTrackCode = $trackCode;   // pre-set from clicked track row
        $this->zlmTypeId = null;
        $this->messageToStationConfigId = null;
        $this->showMessageModal = true;
    }

    public function saveMessage(): void
    {
        $this->validate([
            'messageHour' => 'required|integer|between:0,23',
            'messageMinute' => 'required|integer|between:0,59',
        ]);

        $book = $this->getSelectedBook();
        if (! $book) {
            return;
        }

        // Resolve actual message type: 'zlm' → look up code from InfZuglaufmeldungType
        $messageType = $this->activeMessageType;
        if ($messageType === 'zlm') {
            if (! $this->zlmTypeId) {
                Notification::make()
                    ->danger()
                    ->title(__('railsky.zlb.messages.select_zlm_type'))
                    ->send();

                return;
            }
            $zlmType = \App\Models\InfZuglaufmeldungType::find($this->zlmTypeId);
            if (! $zlmType) {
                return;
            }
            $messageType = $zlmType->code;
        }

        // Check explicit section lock for Fe
        if ($messageType === 'Fe' && $book->isSectionLocked($this->activeStationConfigId)) {
            Notification::make()
                ->danger()
                ->title(__('railsky.zlb.messages.section_locked'))
                ->send();

            return;
        }

        // Check double-occupancy: prevent Fe if another train already occupies this section
        if ($messageType === 'Fe') {
            $occupiedByOther = $book->entries
                ->where('id', '!=', $this->activeEntryId)
                ->filter(fn ($e) => $e->isSectionOccupied($this->activeStationConfigId))
                ->isNotEmpty();

            if ($occupiedByOther) {
                Notification::make()
                    ->danger()
                    ->title(__('railsky.zlb.messages.section_occupied_by_other'))
                    ->send();

                return;
            }
        }

        ZlbEntryMessage::create([
            'zlb_entry_id' => $this->activeEntryId,
            'zlb_station_config_id' => $this->activeStationConfigId,
            'message_type' => $messageType,
            'track_code' => $this->activeTrackCode ?: null,
            'time_hour' => $this->messageHour,
            'time_minute' => $this->messageMinute,
            'recorded_by_user_id' => Auth::id(),
            'notes' => $this->messageNotes ?: null,
            'created_at' => now(),
        ]);

        // ----------------------------------------------------------------
        // Update section occupation tracking (correct direction-aware logic)
        //
        // Convention: section_status_overview[X.id] = state of the section
        // bar BEFORE station X (i.e., the section entering X from the left).
        //
        // For OUTBOUND Fe at station X going to Y:
        //   Mark stations with sort_order in (X.so, Y.so] as occupied.
        //   → SecBar(X+1) through SecBar(Y) get highlighted red.
        //
        // For INBOUND Fe at station X going to Z (Z < X):
        //   Mark stations with sort_order in (Z.so, X.so] as occupied.
        //   → SecBar(Z+1) through SecBar(X) get highlighted red.
        //
        // For OUTBOUND Ak at station X:
        //   Free all sections at sort_order ≤ X.so.
        //
        // For INBOUND Ak at station X:
        //   Free all sections at sort_order ≥ X.so (the section from X
        //   towards higher sort_order was traversed inbound).
        // ----------------------------------------------------------------
        $entry = ZlbEntry::find($this->activeEntryId);
        if ($entry && ($messageType === 'Fe' || $messageType === 'Ak')) {
            $config = $this->getSelectedConfiguration();
            $allStations = $config->stationConfigs->sortBy('sort_order')->values();
            $currentSt = $allStations->firstWhere('id', $this->activeStationConfigId);

            if ($currentSt) {
                if ($messageType === 'Fe') {
                    // Determine target station for the range
                    if ($this->messageToStationConfigId) {
                        $targetSt = $allStations->firstWhere('id', $this->messageToStationConfigId);
                    } else {
                        // Single-section: next station in direction of travel
                        if ($entry->isOutbound()) {
                            $targetSt = $allStations
                                ->first(fn ($s) => $s->sort_order > $currentSt->sort_order);
                        } else {
                            $targetSt = $allStations
                                ->last(fn ($s) => $s->sort_order < $currentSt->sort_order);
                        }
                    }

                    if ($targetSt) {
                        $minSo = min($currentSt->sort_order, $targetSt->sort_order);
                        $maxSo = max($currentSt->sort_order, $targetSt->sort_order);
                        $entry->markSectionsOccupiedInRange($allStations, $minSo, $maxSo);
                    }
                } elseif ($messageType === 'Ak') {
                    if ($entry->isOutbound()) {
                        // Free all sections at or before this station
                        $entry->markSectionsFreeThroughStation($allStations, $currentSt->sort_order);
                    } else {
                        // Free all sections at or after this station (inbound arrived from higher so)
                        $entry->markSectionsFreeFromStation($allStations, $currentSt->sort_order);
                    }
                }
            }
        }

        $this->showMessageModal = false;

        Notification::make()
            ->success()
            ->title(__('railsky.zlb.messages.message_saved'))
            ->send();
    }

    // ========================================
    // Section Lock
    // ========================================

    public function openLockModal(int $stationConfigId): void
    {
        $this->activeStationConfigId = $stationConfigId;
        $this->lockType = 'Ereignis';
        $this->lockReasonText = '';
        $this->lockRequiresElevated = false;
        $this->showLockModal = true;
    }

    public function saveLock(): void
    {
        $this->validate([
            'lockType' => 'required',
            'lockReasonText' => 'nullable|string|max:500',
        ]);

        $book = $this->getSelectedBook();
        if (! $book) {
            return;
        }

        $lock = ZlbSectionLock::create([
            'zlb_book_id' => $book->id,
            'zlb_station_config_id' => $this->activeStationConfigId,
            'lock_type' => $this->lockType,
            'reason_text' => $this->lockReasonText ?: null,
            'locked_from' => now(),
            'requires_elevated_permission' => $this->lockRequiresElevated,
            'locked_by_user_id' => Auth::id(),
            'status' => 'active',
        ]);

        ZlbSectionLockLog::create([
            'zlb_section_lock_id' => $lock->id,
            'action' => 'locked',
            'action_by_user_id' => Auth::id(),
            'action_at' => now(),
            'reason_note' => $this->lockReasonText ?: null,
        ]);

        $this->showLockModal = false;

        Notification::make()
            ->warning()
            ->title(__('railsky.zlb.messages.section_locked_success'))
            ->send();
    }

    public function liftLock(int $lockId): void
    {
        $lock = ZlbSectionLock::find($lockId);
        if (! $lock) {
            return;
        }

        if ($lock->requiresElevated()) {
            Notification::make()
                ->danger()
                ->title(__('railsky.zlb.messages.insufficient_permission'))
                ->send();

            return;
        }

        $lock->lift(Auth::user());

        Notification::make()
            ->success()
            ->title(__('railsky.zlb.messages.lock_lifted'))
            ->send();
    }

    // ========================================
    // Remark
    // ========================================

    public function openRemarkModal(int $entryId): void
    {
        $this->activeEntryId = $entryId;
        $this->remarkText = '';
        $this->showRemarkModal = true;
    }

    public function saveRemark(): void
    {
        $this->validate([
            'remarkText' => 'required|string|max:1000',
        ]);

        ZlbRemark::create([
            'zlb_entry_id' => $this->activeEntryId,
            'remark_text' => $this->remarkText,
            'recorded_by_user_id' => Auth::id(),
            'created_at' => now(),
        ]);

        $this->showRemarkModal = false;

        Notification::make()
            ->success()
            ->title(__('railsky.zlb.messages.remark_saved'))
            ->send();
    }

    // ========================================
    // ZLB-Befehl
    // ========================================

    public function openCommandModal(int $entryId): void
    {
        $this->commandEntryId = $entryId;
        $this->showCommandModal = true;
    }

    // ========================================
    // Navigation
    // ========================================

    public static function getNavigationLabel(): string
    {
        return __('railsky.zlb.pages.book.navigation_label');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('railsky.navigation.groups.zlb');
    }
}
