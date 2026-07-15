<?php

declare(strict_types=1);

use Cbox\Dns\Dns;

it('renders findings and exits according to the report', function () {
    $this->fakeDns();

    // Compute the deterministic expected exit from the same faked engine.
    $report = app(Dns::class)->diagnose('example.com');

    expect($report->findings)->not->toBeEmpty();

    $this->artisan('dns:diagnose', ['domain' => 'example.com'])
        ->assertExitCode($report->hasErrors() ? 1 : 0);
});
