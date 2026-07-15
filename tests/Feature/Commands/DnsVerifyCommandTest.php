<?php

declare(strict_types=1);

use Cbox\Dns\Enums\RecordType;

beforeEach(function () {
    $this->stubZone('example.com', ['ns1.example.com' => '203.0.113.10']);
});

it('verifies a domain publishing the challenge token', function () {
    $this->fakeDns()->stub('_cbox-challenge.example.com', RecordType::TXT, ['good-token']);

    $this->artisan('dns:verify', ['domain' => 'example.com', 'token' => 'good-token'])
        ->expectsOutputToContain('_cbox-challenge.example.com')
        ->expectsOutputToContain('VERIFIED')
        ->assertExitCode(0);
});

it('fails when the token does not match', function () {
    $this->fakeDns()->stub('_cbox-challenge.example.com', RecordType::TXT, ['other-token']);

    $this->artisan('dns:verify', ['domain' => 'example.com', 'token' => 'good-token'])
        ->assertExitCode(1);
});
