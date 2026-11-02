<?php

declare(strict_types=1);

use Cbox\Dns\DomainConnect\PublicKeyRecords;
use Cbox\Dns\Enums\RecordType;

beforeEach(function (): void {
    $this->fakeDomainConnect();
});

it('prints the TXT records for the configured key and verifies them in any order', function (): void {
    $pem = domainConnectFixture('test-private.pem');
    $publicPem = domainConnectFixture('test-public.pem');
    config()->set('dns.domain_connect.private_key', $pem);

    $records = PublicKeyRecords::for($publicPem);

    $this->artisan('dns:domain-connect:keys')
        ->expectsOutputToContain('p=1,a=RS256,d=')
        ->expectsOutput($records[count($records) - 1])
        ->assertExitCode(0);

    $this->fakeDns()->stub('_dcpubkeyv1.cbox.dk', RecordType::TXT, array_reverse($records));

    $this->artisan('dns:domain-connect:keys', ['--verify' => true, '--domain' => 'cbox.dk'])
        ->expectsOutputToContain('MATCH')
        ->doesntExpectOutputToContain('MISMATCH')
        ->assertExitCode(0);
});

it('reports a mismatch when the live records carry a different key', function (): void {
    config()->set('dns.domain_connect.private_key', domainConnectFixture('test-private.pem'));

    $records = PublicKeyRecords::for(domainConnectFixture('test-public.pem'));
    $records[1] = 'p=2,a=RS256,d='.strrev(substr($records[1], strlen('p=2,a=RS256,d=')));
    $this->fakeDns()->stub('_dcpubkeyv1.cbox.dk', RecordType::TXT, $records);

    $this->artisan('dns:domain-connect:keys', ['--verify' => true, '--domain' => 'cbox.dk'])
        ->expectsOutputToContain('MISMATCH')
        ->assertExitCode(1);
});

it('reports a mismatch when the live records are malformed', function (): void {
    config()->set('dns.domain_connect.private_key', domainConnectFixture('test-private.pem'));
    $this->fakeDns()->stub('_dcpubkeyv1.cbox.dk', RecordType::TXT, ['v=spf1 -all']);

    $this->artisan('dns:domain-connect:keys', ['--verify' => true, '--domain' => 'cbox.dk'])
        ->expectsOutputToContain('p= (from 1)')
        ->expectsOutputToContain('MISMATCH')
        ->assertExitCode(1);
});

it('exits 1 from keys when no private key is configured', function (): void {
    config()->set('dns.domain_connect.private_key', null);

    $this->artisan('dns:domain-connect:keys')
        ->expectsOutputToContain('DNS_DOMAIN_CONNECT_PRIVATE_KEY')
        ->assertExitCode(1);
});

it('exits 1 when --verify is given without --domain', function (): void {
    config()->set('dns.domain_connect.private_key', domainConnectFixture('test-private.pem'));

    $this->artisan('dns:domain-connect:keys', ['--verify' => true])
        ->expectsOutputToContain('--domain')
        ->assertExitCode(1);
});

it('exits 1 from keys when the key is too short for the signer', function (): void {
    config()->set('dns.domain_connect.private_key', domainConnectFixture('test-rsa-1024.pem'));

    $this->artisan('dns:domain-connect:keys')
        ->expectsOutputToContain('at least 2048 bits')
        ->doesntExpectOutputToContain('p=1,a=RS256')
        ->assertExitCode(1);
});
