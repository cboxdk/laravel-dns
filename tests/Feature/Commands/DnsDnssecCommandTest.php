<?php

declare(strict_types=1);

it('reports a bogus chain when the root DNSKEY cannot be validated', function () {
    // With no DNSKEY stubbed, the chain walk cannot anchor on the trust anchor,
    // which is a deterministic, offline "bogus" outcome.
    $this->fakeDns();

    $this->artisan('dns:dnssec', ['domain' => 'example.com'])
        ->expectsOutputToContain('BOGUS')
        ->assertExitCode(1);
});
