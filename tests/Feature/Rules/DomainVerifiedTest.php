<?php

declare(strict_types=1);

use Cbox\Dns\Enums\RecordType;
use Cbox\LaravelDns\Rules\DomainVerified;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    $this->stubZone('example.com', ['ns1.example.com' => '203.0.113.10']);
});

it('passes when the domain publishes the challenge token', function () {
    $this->fakeDns()->stub('_cbox-challenge.example.com', RecordType::TXT, ['team-token']);

    $validator = Validator::make(
        ['domain' => 'example.com'],
        ['domain' => [new DomainVerified('team-token')]],
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when the token is absent or wrong', function () {
    $this->fakeDns()->stub('_cbox-challenge.example.com', RecordType::TXT, ['wrong']);

    $validator = Validator::make(
        ['domain' => 'example.com'],
        ['domain' => [new DomainVerified('team-token')]],
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('domain'))->toContain('verified');
});
