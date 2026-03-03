<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Hash;

/**
 * ZLB Command — Electronic ZLB-Befehl (Vordruck 436.0001V04).
 * Full workflow: draft → sms_sent → location_pending → location_confirmed → active → completed/revoked
 * Module: Infrastructure — Feature: inf_train_control
 */
class ZlbCommand extends Model
{
    protected $table = 'zlb_commands';

    // Status constants
    const STATUS_DRAFT = 'draft';

    const STATUS_SMS_SENT = 'sms_sent';

    const STATUS_LOCATION_PENDING = 'location_pending';

    const STATUS_LOCATION_CONFIRMED = 'location_confirmed';

    const STATUS_LOCATION_REJECTED = 'location_rejected';

    const STATUS_ACTIVE = 'active';

    const STATUS_COMPLETED = 'completed';

    const STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'tenant_id',
        'zlb_book_id',
        'zlb_entry_id',
        'sequence_number',
        'zug_oder_sperrfahrt_nummer',
        // Section a)
        'a_speed_kmh', 'a_auf_sicht', 'a_locations', 'a_grund_number', 'a_grund_text',
        // Section b)
        'b_signal_type', 'b_signal_name', 'b_zuglaufstelle',
        // Section c) Nr. 1
        'c1_type', 'c1_zug_number', 'c1_zuglaufstelle', 'c1_anstatt_in',
        // Section c) Nr. 2
        'c2_first_zug_number', 'c2_second_zug_number', 'c2_zuglaufstelle',
        // Section d) Nr. 1
        'd1_zuglaufstelle', 'd1_gibt_ab', 'd1_holt_ein', 'd1_own_messages', 'd1_other_zug_number', 'd1_other_messages',
        // Section d) Nr. 2
        'd2_zuglaufstelle', 'd2_own_messages', 'd2_other_zug_number', 'd2_other_messages',
        // Section e)
        'e_bf_bft', 'e_einfahrgleis', 'e_aus_richtung', 'e_ueber_rangierhalttafel',
        'e_weiche_number', 'e_hinaus_bis', 'e_uhr_erlaubt',
        // Section f)
        'f_freitext',
        // SMS + PIN
        'sms_phone_number', 'sms_sent_at', 'pin_code_hash', 'pin_expires_at', 'tf_access_at',
        // Location
        'location_type', 'location_km', 'location_station', 'location_track',
        'location_signal', 'location_signal_km', 'location_submitted_at',
        // Location confirmation
        'location_status', 'location_confirmed_at', 'location_rejected_at',
        'location_confirmed_by_user_id', 'location_rejection_reason',
        // Tf acknowledgement
        'tf_acknowledged_at', 'tf_completed_at',
        // Issuance
        'issued_at', 'issued_by_user_id', 'status',
        // Revocation
        'revoked_at', 'revoked_by_user_id', 'revocation_note',
    ];

    protected $casts = [
        'a_auf_sicht' => 'boolean',
        'a_locations' => 'array',
        'd1_gibt_ab' => 'boolean',
        'd1_holt_ein' => 'boolean',
        'e_ueber_rangierhalttafel' => 'boolean',
        'sms_sent_at' => 'datetime',
        'pin_expires_at' => 'datetime',
        'tf_access_at' => 'datetime',
        'location_km' => 'decimal:3',
        'location_signal_km' => 'decimal:3',
        'location_submitted_at' => 'datetime',
        'location_confirmed_at' => 'datetime',
        'location_rejected_at' => 'datetime',
        'tf_acknowledged_at' => 'datetime',
        'tf_completed_at' => 'datetime',
        'issued_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    // Hidden from serialization (security)
    protected $hidden = ['pin_code_hash'];

    // ========================================
    // Relationships
    // ========================================

    public function book(): BelongsTo
    {
        return $this->belongsTo(ZlbBook::class, 'zlb_book_id');
    }

    public function entry(): BelongsTo
    {
        return $this->belongsTo(ZlbEntry::class, 'zlb_entry_id');
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by_user_id');
    }

    public function locationConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'location_confirmed_by_user_id');
    }

    public function revokedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by_user_id');
    }

    // ========================================
    // Scopes
    // ========================================

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopePending($query)
    {
        return $query->whereIn('status', [
            self::STATUS_DRAFT,
            self::STATUS_SMS_SENT,
            self::STATUS_LOCATION_PENDING,
        ]);
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', self::STATUS_COMPLETED);
    }

    // ========================================
    // PIN Workflow Methods
    // ========================================

    /**
     * Generate and store a PIN hash.
     * Returns the plaintext PIN (only time it is available).
     */
    public function generatePin(int $length = 6, int $validityMinutes = 15): string
    {
        $pin = str_pad((string) random_int(0, (int) str_repeat('9', $length)), $length, '0', STR_PAD_LEFT);

        $this->update([
            'pin_code_hash' => Hash::make($pin),
            'pin_expires_at' => now()->addMinutes($validityMinutes),
        ]);

        return $pin;
    }

    /**
     * Verify a plain-text PIN against the stored hash.
     */
    public function verifyPin(string $pin): bool
    {
        if (! $this->pin_code_hash || ! $this->pin_expires_at) {
            return false;
        }

        if (now()->isAfter($this->pin_expires_at)) {
            return false;
        }

        return Hash::check($pin, $this->pin_code_hash);
    }

    /**
     * Record that the Tf accessed the public page.
     */
    public function recordTfAccess(): void
    {
        if (! $this->tf_access_at) {
            $this->update(['tf_access_at' => now()]);
        }
    }

    /**
     * Submit the Tf's location report.
     */
    public function submitLocation(array $locationData): void
    {
        $this->update(array_merge($locationData, [
            'location_submitted_at' => now(),
            'location_status' => 'pending',
            'status' => self::STATUS_LOCATION_PENDING,
        ]));
    }

    /**
     * FDL confirms the Tf's reported location.
     */
    public function confirmLocation(User $fdl): void
    {
        $this->update([
            'location_status' => 'confirmed',
            'location_confirmed_at' => now(),
            'location_confirmed_by_user_id' => $fdl->id,
            'status' => self::STATUS_LOCATION_CONFIRMED,
        ]);
    }

    /**
     * FDL rejects the Tf's reported location.
     */
    public function rejectLocation(User $fdl, string $reason): void
    {
        $this->update([
            'location_status' => 'rejected',
            'location_rejected_at' => now(),
            'location_confirmed_by_user_id' => $fdl->id,
            'location_rejection_reason' => $reason,
            'status' => self::STATUS_LOCATION_REJECTED,
        ]);
    }

    /**
     * Revoke this command.
     */
    public function revoke(User $fdl, string $note): void
    {
        $this->update([
            'status' => self::STATUS_REVOKED,
            'revoked_at' => now(),
            'revoked_by_user_id' => $fdl->id,
            'revocation_note' => $note,
        ]);
    }

    /**
     * Mark as completed by Tf.
     */
    public function completeByTf(): void
    {
        $this->update([
            'tf_completed_at' => now(),
            'status' => self::STATUS_COMPLETED,
        ]);
    }

    // ========================================
    // Helpers
    // ========================================

    public function isPinExpired(): bool
    {
        return $this->pin_expires_at && now()->isAfter($this->pin_expires_at);
    }

    public function isRevoked(): bool
    {
        return $this->status === self::STATUS_REVOKED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isAwaitingLocationConfirmation(): bool
    {
        return $this->status === self::STATUS_LOCATION_PENDING;
    }

    public function tfCanViewCommand(): bool
    {
        return in_array($this->status, [
            self::STATUS_LOCATION_CONFIRMED,
            self::STATUS_ACTIVE,
            self::STATUS_COMPLETED,
        ]);
    }
}
