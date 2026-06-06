<?php

use App\Models\ZlbBook;
use App\Models\ZlbCommand;
use App\Models\ZlbCommandReason;
use App\Models\ZlbConfiguration;
use App\Services\ZlbCommandPdfService;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->user = createUser();

    $lineId = DB::table('inf_lines')->insertGetId([
        'code' => 'TEST-'.rand(1000, 9999),
        'name' => 'Teststrecke',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->configuration = ZlbConfiguration::create([
        'inf_line_id' => $lineId,
        'name' => 'ZLB Teststrecke',
        'zugleiter_standort' => 'Berlin',
        'is_active' => true,
    ]);

    $this->book = ZlbBook::create([
        'zlb_configuration_id' => $this->configuration->id,
        'date' => now()->toDateString(),
        'zugleiter_user_id' => $this->user->id,
        'status' => 'open',
    ]);
});

it('can create a zlb command with section a content', function () {
    $command = ZlbCommand::create([
        'zlb_book_id' => $this->book->id,
        'sequence_number' => 1,
        'zug_oder_sperrfahrt_nummer' => '12345',
        'a_speed_kmh' => 40,
        'a_auf_sicht' => false,
        'a_grund_text' => 'Baustelle auf Strecke',
        'status' => ZlbCommand::STATUS_DRAFT,
    ]);

    expect($command)->toBeInstanceOf(ZlbCommand::class)
        ->and($command->zug_oder_sperrfahrt_nummer)->toBe('12345')
        ->and($command->a_speed_kmh)->toBe(40)
        ->and($command->a_grund_text)->toBe('Baustelle auf Strecke')
        ->and($command->status)->toBe(ZlbCommand::STATUS_DRAFT)
        ->and(ZlbCommand::find($command->id))->not->toBeNull();
});

it('zlb command links back to configuration through book', function () {
    $command = ZlbCommand::create([
        'zlb_book_id' => $this->book->id,
        'sequence_number' => 1,
        'zug_oder_sperrfahrt_nummer' => '99999',
        'status' => ZlbCommand::STATUS_DRAFT,
    ]);

    $book = $command->book;
    expect($book->id)->toBe($this->book->id)
        ->and($book->configuration->id)->toBe($this->configuration->id)
        ->and($book->configuration->name)->toBe('ZLB Teststrecke');
});

it('zlb command reason can be created and is retrievable', function () {
    $reason = ZlbCommandReason::create([
        'tenant_id' => null,
        'reason_number' => 'R001',
        'reason_text' => 'Gleisstörung auf Strecke',
        'speed_type' => ZlbCommandReason::SPEED_AUF_SICHT,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    expect($reason)->toBeInstanceOf(ZlbCommandReason::class)
        ->and($reason->reason_number)->toBe('R001')
        ->and($reason->speed_type)->toBe(ZlbCommandReason::SPEED_AUF_SICHT);

    $found = ZlbCommandReason::where('reason_number', 'R001')->first();
    expect($found->id)->toBe($reason->id);
});

it('zlb command status transitions follow the expected workflow', function () {
    $command = ZlbCommand::create([
        'zlb_book_id' => $this->book->id,
        'sequence_number' => 1,
        'zug_oder_sperrfahrt_nummer' => '77777',
        'status' => ZlbCommand::STATUS_DRAFT,
    ]);

    expect($command->status)->toBe(ZlbCommand::STATUS_DRAFT);

    $command->update(['status' => ZlbCommand::STATUS_SMS_SENT, 'sms_sent_at' => now()]);
    expect($command->status)->toBe(ZlbCommand::STATUS_SMS_SENT);

    $command->update(['status' => ZlbCommand::STATUS_ACTIVE, 'issued_at' => now()]);
    expect($command->status)->toBe(ZlbCommand::STATUS_ACTIVE);
});

it('public zlb befehl route is accessible without authentication', function () {
    $response = $this->get('/zlb/befehl');

    expect($response->status())->toBe(200);
});

it('zlb command can generate a pdf', function () {
    $command = ZlbCommand::create([
        'zlb_book_id' => $this->book->id,
        'sequence_number' => 1,
        'zug_oder_sperrfahrt_nummer' => '55555',
        'a_speed_kmh' => 60,
        'a_grund_text' => 'Temporary speed restriction',
        'status' => ZlbCommand::STATUS_ACTIVE,
        'issued_at' => now(),
        'issued_by_user_id' => $this->user->id,
    ]);

    $service = app(ZlbCommandPdfService::class);
    $pdf = $service->generateForCommand($command);

    expect($pdf)->toBeString()
        ->and(strlen($pdf))->toBeGreaterThan(100);
});

it('completed book shows correct status', function () {
    $this->book->update(['status' => 'closed', 'closed_at' => now()]);

    expect($this->book->fresh()->status)->toBe('closed')
        ->and($this->book->fresh()->closed_at)->not->toBeNull();
});
