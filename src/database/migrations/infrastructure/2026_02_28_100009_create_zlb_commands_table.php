<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * ZLB Commands — Electronic ZLB-Befehl (corresponds to Vordruck 436.0001V04)
 * Full workflow: draft → sms_sent → location_pending → location_confirmed → active → completed/revoked
 * Module: Infrastructure — Feature: inf_train_control
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zlb_commands', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->index();
            $table->unsignedBigInteger('zlb_book_id')->index();
            $table->unsignedBigInteger('zlb_entry_id')->nullable()->index();
            $table->unsignedSmallInteger('sequence_number')->comment('Running number per book/service');
            $table->string('zug_oder_sperrfahrt_nummer')->comment('Train or track closure movement number');

            // --- Abschnitt a) Geschwindigkeit / Sicht ---
            $table->unsignedSmallInteger('a_speed_kmh')->nullable()->comment('Maximum speed in km/h');
            $table->boolean('a_auf_sicht')->default(false)->comment('Drive on sight (Auf Sicht fahren)');
            $table->jsonb('a_locations')->nullable()->comment('[{station, von_km_oder_sig, bis_km_oder_sig}]');
            $table->string('a_grund_number')->nullable()->comment('Reason number from Ril 436 list');
            $table->text('a_grund_text')->nullable()->comment('Free-text reason for section a)');

            // --- Abschnitt b) Signal ---
            $table->enum('b_signal_type', [
                'Einfahrsignal', 'Ausfahrsignal', 'Zwischensignal',
                'Blocksignal', 'Sperrsignal', 'Deckungssignal',
            ])->nullable();
            $table->string('b_signal_name')->nullable();
            $table->string('b_zuglaufstelle')->nullable();

            // --- Abschnitt c) Nr. 1 Kreuzung/Überholung ---
            $table->enum('c1_type', ['kreuzt_mit', 'ueberholt', 'wird_ueberholt_von'])->nullable();
            $table->string('c1_zug_number')->nullable();
            $table->string('c1_zuglaufstelle')->nullable();
            $table->string('c1_anstatt_in')->nullable();

            // --- Abschnitt c) Nr. 2 ---
            $table->string('c2_first_zug_number')->nullable();
            $table->string('c2_second_zug_number')->nullable();
            $table->string('c2_zuglaufstelle')->nullable();

            // --- Abschnitt d) Nr. 1 Zuglaufmeldungen ---
            $table->string('d1_zuglaufstelle')->nullable();
            $table->boolean('d1_gibt_ab')->default(false);
            $table->boolean('d1_holt_ein')->default(false);
            $table->text('d1_own_messages')->nullable();
            $table->string('d1_other_zug_number')->nullable();
            $table->text('d1_other_messages')->nullable();

            // --- Abschnitt d) Nr. 2 ---
            $table->string('d2_zuglaufstelle')->nullable();
            $table->text('d2_own_messages')->nullable();
            $table->string('d2_other_zug_number')->nullable();
            $table->text('d2_other_messages')->nullable();

            // --- Abschnitt e) Einfahrt/Rangieren ---
            $table->string('e_bf_bft')->nullable()->comment('Bahnhof/Bahnhofsteil');
            $table->string('e_einfahrgleis')->nullable();
            $table->string('e_aus_richtung')->nullable();
            $table->boolean('e_ueber_rangierhalttafel')->default(false);
            $table->string('e_weiche_number')->nullable();
            $table->string('e_hinaus_bis')->nullable();
            $table->string('e_uhr_erlaubt')->nullable()->comment('Permitted time (Uhr erlaubt)');

            // --- Abschnitt f) Freitext ---
            $table->text('f_freitext')->nullable();

            // --- SMS + PIN Workflow ---
            $table->string('sms_phone_number')->nullable();
            $table->timestamp('sms_sent_at')->nullable();
            $table->string('pin_code_hash')->nullable()->comment('bcrypt hash of the PIN — never stored in plaintext');
            $table->timestamp('pin_expires_at')->nullable();
            $table->timestamp('tf_access_at')->nullable()->comment('When the Tf accessed the public page');

            // --- Location reported by Tf ---
            $table->enum('location_type', ['km', 'station_track', 'before_signal'])->nullable();
            $table->decimal('location_km', 8, 3)->nullable();
            $table->string('location_station')->nullable();
            $table->string('location_track')->nullable();
            $table->string('location_signal')->nullable();
            $table->decimal('location_signal_km', 8, 3)->nullable();
            $table->timestamp('location_submitted_at')->nullable();

            // --- FDL Location Confirmation ---
            $table->enum('location_status', ['pending', 'confirmed', 'rejected'])->default('pending');
            $table->timestamp('location_confirmed_at')->nullable();
            $table->timestamp('location_rejected_at')->nullable();
            $table->unsignedBigInteger('location_confirmed_by_user_id')->nullable()->index();
            $table->text('location_rejection_reason')->nullable();

            // --- Tf Acknowledgement ---
            $table->timestamp('tf_acknowledged_at')->nullable()->comment('Tf confirmed seeing the command');
            $table->timestamp('tf_completed_at')->nullable()->comment('Tf marked command as completed');

            // --- Issuance + Status ---
            $table->timestamp('issued_at')->nullable();
            $table->unsignedBigInteger('issued_by_user_id')->nullable()->index();
            $table->enum('status', [
                'draft',
                'sms_sent',
                'location_pending',
                'location_confirmed',
                'location_rejected',
                'active',
                'completed',
                'revoked',
            ])->default('draft');
            $table->timestamp('revoked_at')->nullable();
            $table->unsignedBigInteger('revoked_by_user_id')->nullable()->index();
            $table->text('revocation_note')->nullable();

            $table->timestamps();

            $table->foreign('zlb_book_id')->references('id')->on('zlb_books')->cascadeOnDelete();
            $table->foreign('zlb_entry_id')->references('id')->on('zlb_entries')->nullOnDelete();
            $table->foreign('location_confirmed_by_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('issued_by_user_id')->references('id')->on('users')->nullOnDelete();
            $table->foreign('revoked_by_user_id')->references('id')->on('users')->nullOnDelete();

            $table->index(['tenant_id', 'status']);
            $table->index(['zlb_book_id', 'sequence_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zlb_commands');
    }
};
