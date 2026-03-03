<?php

namespace App\Http\Controllers;

use App\Models\ZlbCommand;
use App\Services\ZlbCommandPdfService;
use Illuminate\Http\Request;

/**
 * Public ZLB-Befehl controller — no authentication required.
 * Used by the Triebfahrzeugführer (Tf) to:
 *   1. Enter their train number + PIN to identify themselves
 *   2. Submit their current location
 *   3. View the command after FDL confirmation
 *   4. Download a PDF copy
 *   5. Mark the command as completed
 *
 * Fixed URL: /{tenant}.railsky.app/zlb/befehl
 * The SMS contains only the PIN (no URL token).
 */
class ZlbPublicCommandController extends Controller
{
    /**
     * Step 1 — Show the PIN entry form (or current step if session active).
     */
    public function show(Request $request)
    {
        $commandId = $request->session()->get('zlb_command_id');
        $command = $commandId ? ZlbCommand::find($commandId) : null;

        if ($command && $command->isRevoked()) {
            $request->session()->forget('zlb_command_id');
            $command = null;
        }

        return view('zlb.command-public', [
            'command' => $command,
            'step' => $this->resolveStep($request, $command),
        ]);
    }

    /**
     * Step 2 — Verify the PIN entered by the Tf.
     */
    public function verifyPin(Request $request)
    {
        $request->validate([
            'train_number' => 'required|string|max:20',
            'pin' => 'required|string|min:4|max:10',
        ]);

        $command = ZlbCommand::where('zug_oder_sperrfahrt_nummer', $request->train_number)
            ->whereIn('status', [
                ZlbCommand::STATUS_SMS_SENT,
                ZlbCommand::STATUS_LOCATION_PENDING,
                ZlbCommand::STATUS_LOCATION_CONFIRMED,
                ZlbCommand::STATUS_ACTIVE,
            ])
            ->latest()
            ->first();

        if (! $command || ! $command->verifyPin($request->pin)) {
            return back()->withErrors(['pin' => __('railsky.zlb.public.pin_invalid')]);
        }

        if ($command->isPinExpired()) {
            return back()->withErrors(['pin' => __('railsky.zlb.public.pin_expired')]);
        }

        $command->recordTfAccess();

        $request->session()->put('zlb_command_id', $command->id);

        return redirect()->route('zlb.command.show');
    }

    /**
     * Step 3 — Tf submits their location.
     */
    public function submitLocation(Request $request)
    {
        $command = $this->getSessionCommand($request);
        if (! $command) {
            return redirect()->route('zlb.command.show');
        }

        $validated = $request->validate([
            'location_type' => 'required|in:km,station_track,before_signal',
            'location_km' => 'nullable|numeric|required_if:location_type,km',
            'location_station' => 'nullable|string|max:100|required_if:location_type,station_track',
            'location_track' => 'nullable|string|max:20|required_if:location_type,station_track',
            'location_signal' => 'nullable|string|max:100|required_if:location_type,before_signal',
            'location_signal_km' => 'nullable|numeric',
        ]);

        $command->submitLocation($validated);

        return redirect()->route('zlb.command.show');
    }

    /**
     * Step 5 — Tf marks the command as completed.
     */
    public function complete(Request $request)
    {
        $command = $this->getSessionCommand($request);
        if (! $command || ! $command->tfCanViewCommand()) {
            return redirect()->route('zlb.command.show');
        }

        $command->completeByTf();

        $request->session()->forget('zlb_command_id');

        return redirect()->route('zlb.command.show')
            ->with('success', __('railsky.zlb.public.command_completed'));
    }

    /**
     * Download the ZLB-Befehl as PDF.
     */
    public function pdf(Request $request, ZlbCommandPdfService $pdfService)
    {
        $command = $this->getSessionCommand($request);
        if (! $command || ! $command->tfCanViewCommand()) {
            abort(403);
        }

        return $pdfService->downloadResponse($command);
    }

    // ========================================
    // Helpers
    // ========================================

    private function getSessionCommand(Request $request): ?ZlbCommand
    {
        $commandId = $request->session()->get('zlb_command_id');
        if (! $commandId) {
            return null;
        }

        return ZlbCommand::find($commandId);
    }

    private function resolveStep(Request $request, ?ZlbCommand $command): string
    {
        if (! $command) {
            return 'pin_entry';
        }

        return match ($command->status) {
            ZlbCommand::STATUS_SMS_SENT => 'location_form',
            ZlbCommand::STATUS_LOCATION_PENDING => 'waiting_confirmation',
            ZlbCommand::STATUS_LOCATION_CONFIRMED,
            ZlbCommand::STATUS_ACTIVE => 'command_view',
            ZlbCommand::STATUS_COMPLETED => 'completed',
            ZlbCommand::STATUS_REVOKED => 'revoked',
            default => 'pin_entry',
        };
    }
}
