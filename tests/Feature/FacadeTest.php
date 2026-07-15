<?php

declare(strict_types=1);

use Cbox\Dns\Enums\RecordType;
use Cbox\LaravelDns\Facades\Dns;

it('resolves the facade to the container Dns instance', function () {
    expect(Dns::getFacadeRoot())->toBe(app(Cbox\Dns\Dns::class));
});

it('proxies lookups to the underlying core through the fake resolver', function () {
    $this->fakeDns()->stub('example.com', RecordType::A, ['93.184.216.34']);

    $response = Dns::lookup('example.com', RecordType::A);

    expect($response->values())->toBe(['93.184.216.34']);
    $this->fakeDns()->assertQueried('example.com', RecordType::A);
});

it('proxies domain verification through the fake resolver', function () {
    $this->stubZone('example.com', ['ns1.example.com' => '203.0.113.10']);
    $this->fakeDns()->stub('_cbox-challenge.example.com', RecordType::TXT, ['secret-token']);

    expect(Dns::verifyDomain('example.com', 'secret-token'))->toBeTrue()
        ->and(Dns::verifyDomain('example.com', 'wrong-token'))->toBeFalse();
});

it('exposes the challenge host through the facade', function () {
    expect(Dns::challengeHost('Example.com'))->toBe('_cbox-challenge.example.com');
});
