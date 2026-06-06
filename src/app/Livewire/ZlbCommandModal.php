<?php

namespace App\Livewire;

use App\Models\ZlbBook;
use App\Models\ZlbCommand;
use App\Models\ZlbCommandReason;
use App\Models\ZlbEntry;
use App\Models\ZlbStationConfig;
use App\Services\ZlbSmsService;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * ZLB-Befehl Modal — full workflow for creating and sending a ZLB command.
 * Sections a-f, SMS dispatch with PIN, location confirmation.
 */
class ZlbCommandModal extends Component
{
    public int $bookId;

    public ?int $entryId = null;

    // Loaded models
    public ?ZlbBook $book = null;

    public ?ZlbEntry $entry = null;

    public ?ZlbCommand $command = null;

    // Step tracking
    public string $step = 'form'; // form | sms | location_pending | location_confirmed | revoked

    // ========================================
    // Reference data (loaded in mount)
    // ========================================

    /** Available reasons for section a) — keyed by ID: 'Nr. X — Text' */
    public array $reasonOptions = [];

    /** Reason metadata by ID for client-side auto-fill */
    public array $reasonMeta = [];

    /** Station options for sections c/d/e: name => name */
    public array $stationOptions = [];

    /** Station config ID => name (for section f) */
    public array $stationConfigOptions = [];

    /** Pre-defined location messages for currently selected section f) station */
    public array $locationMessageSuggestions = [];

    // ========================================
    // Form fields — Sections a-f
    // ========================================

    // Header
    public string $zugNummer = '';

    // Section a)
    public bool $sectionAEnabled = false;

    public string $aSelectedReasonId = '';   // FK to zlb_command_reasons

    public ?int $aSpeedKmh = null;

    public bool $aAufSicht = false;

    public string $aLocations = ''; // JSON array as textarea

    public string $aGrundNumber = '';

    public string $aGrundText = '';

    // Section b)
    public bool $sectionBEnabled = false;

    public string $bSignalType = '';

    public string $bSignalName = '';

    public string $bZuglaufstelle = '';

    // Section c) Nr. 1
    public bool $sectionC1Enabled = false;

    public string $c1Type = '';

    public string $c1ZugNumber = '';

    public string $c1Zuglaufstelle = '';

    public string $c1AnstattIn = '';

    // Section c) Nr. 2
    public bool $sectionC2Enabled = false;

    public string $c2FirstZugNumber = '';

    public string $c2SecondZugNumber = '';

    public string $c2Zuglaufstelle = '';

    // Section d) Nr. 1
    public bool $sectionD1Enabled = false;

    public string $d1Zuglaufstelle = '';

    public bool $d1GibtAb = false;

    public bool $d1HoltEin = false;

    public string $d1OwnMessages = '';

    public string $d1OtherZugNumber = '';

    public string $d1OtherMessages = '';

    // Section d) Nr. 2
    public bool $sectionD2Enabled = false;

    public string $d2Zuglaufstelle = '';

    public string $d2OwnMessages = '';

    public string $d2OtherZugNumber = '';

    public string $d2OtherMessages = '';

    // Section e)
    public bool $sectionEEnabled = false;

    public string $eBfBft = '';

    public string $eEinfahrgleis = '';

    public string $eAusRichtung = '';

    public bool $eUeberRangierhalttafel = false;

    public string $eWeicheNumber = '';

    public string $eHinausBis = '';

    public string $eUhrErlaubt = '';

    // Section f)
    public bool $sectionFEnabled = false;

    public string $fStationConfigId = '';    // ID of selected station (for loading messages)

    public string $fFreitext = '';

    // SMS
    public string $smsPhoneNumber = '';

    // ========================================
    // Mount
    // ========================================

    public function mount(int $bookId, ?int $entryId = null): void
    {
        $this->bookId = $bookId;
        $this->entryId = $entryId;
        $this->book = ZlbBook::with('configuration.stationConfigs.infElement')->find($bookId);
        $this->entry = $entryId ? ZlbEntry::find($entryId) : null;

        if ($this->entry) {
            $this->zugNummer = $this->entry->train_number;
        }

        $this->loadReasonOptions();
        $this->loadStationOptions();
    }

    // ========================================
    // Reactive handlers
    // ========================================

    /** When a reason is selected, auto-fill speed/auf_sicht fields. */
    public function updatedASelectedReasonId(string $value): void
    {
        if (! $value || ! isset($this->reasonMeta[$value])) {
            return;
        }

        $meta = $this->reasonMeta[$value];
        $this->aGrundNumber = $meta['reason_number'];
        $this->aGrundText = $meta['reason_text'];

        if ($meta['speed_type'] === 'auf_sicht') {
            $this->aAufSicht = true;
            $this->aSpeedKmh = null;
        } elseif ($meta['speed_type'] === 'fixed_km') {
            $this->aAufSicht = false;
            $this->aSpeedKmh = $meta['speed_kmh'];
        }
        // 'variable': leave speed fields as-is, user enters manually
    }

    /** When section f) station changes, load predefined messages for that station. */
    public function updatedFStationConfigId(string $value): void
    {
        if (! $value) {
            $this->locationMessageSuggestions = [];

            return;
        }

        $this->locationMessageSuggestions = ZlbStationConfig::find((int) $value)
            ?->locationMessages()
            ->active()
            ->get()
            ->pluck('message_text')
            ->toArray() ?? [];
    }

    /** Pre-fill section f) Freitext with a suggested message. */
    public function selectLocationMessage(string $messageText): void
    {
        $this->fFreitext = $messageText;
    }

    // ========================================
    // Actions
    // ========================================

    public function saveDraft(): void
    {
        $this->validate(['zugNummer' => 'required|string|max:20']);

        $data = $this->buildCommandData();
        $data['status'] = ZlbCommand::STATUS_DRAFT;

        if ($this->command) {
            $this->command->update($data);
        } else {
            $this->command = ZlbCommand::create(array_merge($data, [
                'zlb_book_id' => $this->bookId,
                'zlb_entry_id' => $this->entryId,
                'sequence_number' => $this->book->getNextCommandSequenceNumber(),
                'issued_at' => now(),
                'issued_by_user_id' => Auth::id(),
            ]));
        }

        Notification::make()->success()->title(__('railsky.zlb.messages.draft_saved'))->send();
    }

    public function sendSms(): void
    {
        $this->validate([
            'zugNummer' => 'required|string|max:20',
            'smsPhoneNumber' => 'required|string|min:10|max:20',
        ]);

        // Save/update the command first
        $this->saveDraft();

        $tenant = tenancy()->tenant;
        $smsService = ZlbSmsService::forTenant($tenant);

        if (! $smsService->isConfigured()) {
            Notification::make()
                ->danger()
                ->title(__('railsky.zlb.messages.sms_not_configured'))
                ->send();

            return;
        }

        // Generate PIN
        $pin = $this->command->generatePin(
            $smsService->getPinLength(),
            $smsService->getPinValidityMinutes()
        );

        // Send SMS
        $sent = $smsService->sendPin($this->smsPhoneNumber, $pin, $this->zugNummer);

        if (! $sent) {
            Notification::make()
                ->danger()
                ->title(__('railsky.zlb.messages.sms_failed'))
                ->body($smsService->getLastError())
                ->persistent()
                ->send();

            return;
        }

        $this->command->update([
            'sms_phone_number' => $this->smsPhoneNumber,
            'sms_sent_at' => now(),
            'status' => ZlbCommand::STATUS_SMS_SENT,
        ]);

        $this->step = 'sms';

        Notification::make()
            ->success()
            ->title(__('railsky.zlb.messages.sms_sent'))
            ->send();
    }

    public function confirmLocation(): void
    {
        if (! $this->command || ! $this->command->isAwaitingLocationConfirmation()) {
            return;
        }

        $this->command->confirmLocation(Auth::user());
        $this->step = 'location_confirmed';

        Notification::make()
            ->success()
            ->title(__('railsky.zlb.messages.location_confirmed'))
            ->send();
    }

    public function rejectLocation(string $reason = ''): void
    {
        if (! $this->command) {
            return;
        }

        $this->command->rejectLocation(Auth::user(), $reason ?: __('railsky.zlb.messages.location_rejected_default'));
        $this->step = 'form';

        Notification::make()
            ->warning()
            ->title(__('railsky.zlb.messages.location_rejected'))
            ->send();
    }

    public function revokeCommand(string $note = ''): void
    {
        if (! $this->command) {
            return;
        }

        $this->command->revoke(Auth::user(), $note ?: __('railsky.zlb.messages.revoked_by_fdl'));
        $this->step = 'revoked';

        Notification::make()
            ->danger()
            ->title(__('railsky.zlb.messages.command_revoked'))
            ->send();
    }

    public function pollForLocationUpdate(): void
    {
        if (! $this->command) {
            return;
        }

        $this->command->refresh();

        if ($this->command->isAwaitingLocationConfirmation()) {
            $this->step = 'location_pending';
        } elseif ($this->command->tfCanViewCommand()) {
            $this->step = 'location_confirmed';
        }
    }

    // ========================================
    // Helpers
    // ========================================

    private function loadReasonOptions(): void
    {
        $tenantId = tenancy()->tenant?->id;

        $reasons = ZlbCommandReason::active()
            ->forTenant($tenantId)
            ->get();

        $this->reasonOptions = $reasons
            ->mapWithKeys(fn ($r) => [(string) $r->id => $r->selectLabel])
            ->toArray();

        $this->reasonMeta = $reasons
            ->mapWithKeys(fn ($r) => [(string) $r->id => [
                'reason_number' => $r->reason_number,
                'reason_text' => $r->reason_text,
                'speed_type' => $r->speed_type,
                'speed_kmh' => $r->speed_kmh,
            ]])
            ->toArray();
    }

    private function loadStationOptions(): void
    {
        if (! $this->book?->configuration) {
            return;
        }

        $stations = $this->book->configuration->stationConfigs;

        // name => name (for c/d/e free-text compatible storage)
        $this->stationOptions = $stations
            ->mapWithKeys(fn ($sc) => [$sc->stationName => $sc->stationName])
            ->toArray();

        // id => name (for section f with message loading)
        $this->stationConfigOptions = $stations
            ->mapWithKeys(fn ($sc) => [(string) $sc->id => $sc->stationName])
            ->toArray();
    }

    private function buildCommandData(): array
    {
        return [
            'zug_oder_sperrfahrt_nummer' => $this->zugNummer,
            // Section a)
            'a_speed_kmh' => $this->sectionAEnabled ? $this->aSpeedKmh : null,
            'a_auf_sicht' => $this->sectionAEnabled && $this->aAufSicht,
            'a_locations' => $this->sectionAEnabled && $this->aLocations
                ? json_decode($this->aLocations, true)
                : null,
            'a_grund_number' => $this->sectionAEnabled ? ($this->aGrundNumber ?: null) : null,
            'a_grund_text' => $this->sectionAEnabled ? ($this->aGrundText ?: null) : null,
            // Section b)
            'b_signal_type' => $this->sectionBEnabled ? ($this->bSignalType ?: null) : null,
            'b_signal_name' => $this->sectionBEnabled ? ($this->bSignalName ?: null) : null,
            'b_zuglaufstelle' => $this->sectionBEnabled ? ($this->bZuglaufstelle ?: null) : null,
            // Section c1)
            'c1_type' => $this->sectionC1Enabled ? ($this->c1Type ?: null) : null,
            'c1_zug_number' => $this->sectionC1Enabled ? ($this->c1ZugNumber ?: null) : null,
            'c1_zuglaufstelle' => $this->sectionC1Enabled ? ($this->c1Zuglaufstelle ?: null) : null,
            'c1_anstatt_in' => $this->sectionC1Enabled ? ($this->c1AnstattIn ?: null) : null,
            // Section c2)
            'c2_first_zug_number' => $this->sectionC2Enabled ? ($this->c2FirstZugNumber ?: null) : null,
            'c2_second_zug_number' => $this->sectionC2Enabled ? ($this->c2SecondZugNumber ?: null) : null,
            'c2_zuglaufstelle' => $this->sectionC2Enabled ? ($this->c2Zuglaufstelle ?: null) : null,
            // Section d1)
            'd1_zuglaufstelle' => $this->sectionD1Enabled ? ($this->d1Zuglaufstelle ?: null) : null,
            'd1_gibt_ab' => $this->sectionD1Enabled && $this->d1GibtAb,
            'd1_holt_ein' => $this->sectionD1Enabled && $this->d1HoltEin,
            'd1_own_messages' => $this->sectionD1Enabled ? ($this->d1OwnMessages ?: null) : null,
            'd1_other_zug_number' => $this->sectionD1Enabled ? ($this->d1OtherZugNumber ?: null) : null,
            'd1_other_messages' => $this->sectionD1Enabled ? ($this->d1OtherMessages ?: null) : null,
            // Section d2)
            'd2_zuglaufstelle' => $this->sectionD2Enabled ? ($this->d2Zuglaufstelle ?: null) : null,
            'd2_own_messages' => $this->sectionD2Enabled ? ($this->d2OwnMessages ?: null) : null,
            'd2_other_zug_number' => $this->sectionD2Enabled ? ($this->d2OtherZugNumber ?: null) : null,
            'd2_other_messages' => $this->sectionD2Enabled ? ($this->d2OtherMessages ?: null) : null,
            // Section e)
            'e_bf_bft' => $this->sectionEEnabled ? ($this->eBfBft ?: null) : null,
            'e_einfahrgleis' => $this->sectionEEnabled ? ($this->eEinfahrgleis ?: null) : null,
            'e_aus_richtung' => $this->sectionEEnabled ? ($this->eAusRichtung ?: null) : null,
            'e_ueber_rangierhalttafel' => $this->sectionEEnabled && $this->eUeberRangierhalttafel,
            'e_weiche_number' => $this->sectionEEnabled ? ($this->eWeicheNumber ?: null) : null,
            'e_hinaus_bis' => $this->sectionEEnabled ? ($this->eHinausBis ?: null) : null,
            'e_uhr_erlaubt' => $this->sectionEEnabled ? ($this->eUhrErlaubt ?: null) : null,
            // Section f)
            'f_freitext' => $this->sectionFEnabled ? ($this->fFreitext ?: null) : null,
        ];
    }

    // ========================================
    // Render
    // ========================================

    public function render()
    {
        return view('livewire.zlb-command-modal');
    }
}
