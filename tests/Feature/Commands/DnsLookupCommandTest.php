<?php

declare(strict_types=1);

use Cbox\Dns\Enums\RecordType;

it('renders a table of records', function () {
    $this->fakeDns()->stub('example.com', RecordType::A, ['93.184.216.34']);

    $this->artisan('dns:lookup', ['host' => 'example.com', 'type' => 'A'])
        ->expectsOutputToContain('93.184.216.34')
        ->assertExitCode(0);
});

it('reports when no records exist', function () {
    $this->fakeDns();

    $this->artisan('dns:lookup', ['host' => 'nowhere.example', 'type' => 'AAAA'])
        ->expectsOutputToContain('No AAAA records')
        ->assertExitCode(0);
});

it('fails on an unknown record type', function () {
    $this->fakeDns();

    $this->artisan('dns:lookup', ['host' => 'example.com', 'type' => 'NOPE'])
        ->assertExitCode(1);
});
