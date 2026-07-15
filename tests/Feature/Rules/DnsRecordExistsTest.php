<?php

declare(strict_types=1);

use Cbox\Dns\Enums\RecordType;
use Cbox\LaravelDns\Rules\DnsRecordExists;
use Illuminate\Support\Facades\Validator;

it('passes when the host has a record of the type', function () {
    $this->fakeDns()->stub('example.com', RecordType::MX, ['mail.example.com']);

    $validator = Validator::make(
        ['mail_domain' => 'example.com'],
        ['mail_domain' => [new DnsRecordExists(RecordType::MX)]],
    );

    expect($validator->passes())->toBeTrue();
});

it('fails when the host has no record of the type', function () {
    $this->fakeDns();

    $validator = Validator::make(
        ['mail_domain' => 'example.com'],
        ['mail_domain' => [new DnsRecordExists(RecordType::MX)]],
    );

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->first('mail_domain'))->toContain('MX');
});

it('fails a non-string value', function () {
    $this->fakeDns();

    $validator = Validator::make(
        ['mail_domain' => 12345],
        ['mail_domain' => [new DnsRecordExists(RecordType::A)]],
    );

    expect($validator->fails())->toBeTrue();
});
