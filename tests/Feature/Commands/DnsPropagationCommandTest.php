<?php

declare(strict_types=1);

use Cbox\Dns\Enums\RecordType;

it('reports a fully propagated record', function () {
    $this->stubZone('example.com', ['ns1.example.com' => '198.51.100.1']);
    // A null-nameserver stub answers both the authoritative read and every public
    // resolver, so their views agree.
    $this->fakeDns()->stub('www.example.com', RecordType::A, ['203.0.113.5']);

    $this->artisan('dns:propagation', [
        'host' => 'www.example.com',
        'type' => 'A',
        'zone' => 'example.com',
    ])
        ->expectsOutputToContain('203.0.113.5')
        ->expectsOutputToContain('PROPAGATED')
        ->assertExitCode(0);
});

it('flags a misconfigured record with no authoritative answer', function () {
    $this->stubZone('example.com', ['ns1.example.com' => '198.51.100.1']);

    $this->artisan('dns:propagation', [
        'host' => 'missing.example.com',
        'type' => 'A',
        'zone' => 'example.com',
    ])
        ->expectsOutputToContain('MISCONFIGURED')
        ->assertExitCode(1);
});

it('fails on an unknown record type', function () {
    $this->fakeDns();

    $this->artisan('dns:propagation', [
        'host' => 'www.example.com',
        'type' => 'NOPE',
        'zone' => 'example.com',
    ])->assertExitCode(1);
});
