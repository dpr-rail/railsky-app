<?php

it('has no translation keys referenced in code but missing from lang/de and lang/en', function () {
    $this->artisan('translations:check-missing')->assertExitCode(0);
});

it('keeps lang/de and lang/en in sync with no key drift', function () {
    $this->artisan('translations:check-drift')->assertExitCode(0);
});
