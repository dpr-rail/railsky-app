<?php

use App\Models\ZlbBook;
use App\Models\ZlbConfiguration;
use Illuminate\Support\Facades\DB;

/**
 * Verifies core degrades gracefully when no private infrastructure add-on
 * package is installed — this is the base test environment. Deliberately
 * does not name any specific add-on here; core has no knowledge of what,
 * if anything, a licensed installation might have installed.
 */
it('has no optional infrastructure add-on registered', function () {
    expect(config('railsky-addons.infra_ext1'))->toBeFalsy();
});

it('lets a zlb book compute its next command sequence number without any add-on installed', function () {
    $this->user = createUser();

    $lineId = DB::table('inf_lines')->insertGetId([
        'code' => 'TEST-'.rand(1000, 9999),
        'name' => 'Teststrecke',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $configuration = ZlbConfiguration::create([
        'inf_line_id' => $lineId,
        'name' => 'ZLB Teststrecke',
        'zugleiter_standort' => 'Berlin',
        'is_active' => true,
    ]);

    $book = ZlbBook::create([
        'zlb_configuration_id' => $configuration->id,
        'date' => now()->toDateString(),
        'zugleiter_user_id' => $this->user->id,
        'status' => 'open',
    ]);

    expect($book->getNextCommandSequenceNumber())->toBe(1);
});
