<?php

namespace Tests;

use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Run once, as part of RefreshDatabase's one-time migrate:fresh — not
     * per-test (that would run inside each test's own rolled-back
     * transaction and never persist). Populates reference/lookup tables
     * (nationalities, element types, ...) that several factories assume
     * exist (e.g. EmployeeFactory's hardcoded nationality_code), without
     * pulling in the rest of DatabaseSeeder (roles, admin user, etc.) that
     * individual tests already set up themselves per this suite's
     * no-auto-seeding convention.
     */
    protected $seeder = ReferenceDataSeeder::class;
}
