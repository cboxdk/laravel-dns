<?php

declare(strict_types=1);

use Cbox\Dns\Enums\RecordType;
use Cbox\Dns\ValueObjects\DnsRecord;
use Cbox\LaravelDns\Config\DnsConfig;

beforeEach(function (): void {
    $this->stubZone('acme.example', ['ns1.acme.example' => '192.0.2.1']);
    $this->fakeDns()->stubRecords('acme.example', RecordType::SOA, [new DnsRecord(RecordType::SOA, 'acme.example', 'ns1. host. 1 1 1 1 1')]);
    config()->set('dns.domain_connect.provider_id', 'cbox.dk');
});

it('prints discovery and exits 1 when the host does not speak domain connect', function (): void {
    $this->fakeDomainConnect();

    $this->artisan('dns:domain-connect:discover', ['name' => 'acme.example'])
        ->expectsOutputToContain('Zone')
        ->expectsOutputToContain('Provider')
        ->expectsOutputToContain('unknown')
        ->assertExitCode(1);
});

it('prints the provider and template support and exits 0 when available', function (): void {
    $this->fakeDns()->stub('_domainconnect.acme.example', RecordType::TXT, ['dc.example'])->stub('dc.example', RecordType::A, ['203.0.113.1']);
    $this->fakeDomainConnect()
        ->stub('https://dc.example/v2/acme.example/settings', 200, ['providerId' => 'p', 'providerName' => 'Acme DNS', 'urlSyncUX' => 'https://dc.example', 'urlAPI' => 'https://dc.example/api'])
        ->stub('https://dc.example/api/v2/domainTemplates/providers/cbox.dk/services/engage-sending', 200, '');

    $this->artisan('dns:domain-connect:discover', [
        'name' => 'acme.example',
        '--template' => __DIR__.'/../../Fixtures/domain-connect/cbox.dk.engage-sending.json',
    ])
        ->expectsOutputToContain('Acme DNS')
        ->expectsOutputToContain('https://dc.example/api')
        ->expectsOutputToContain('yes')
        ->assertExitCode(0);
});

it('prints the error and exits 1 when discovery is refused', function (): void {
    $this->fakeDns()->stub('_domainconnect.acme.example', RecordType::TXT, ['http://dc.example']);
    $this->fakeDomainConnect();

    $this->artisan('dns:domain-connect:discover', ['name' => 'acme.example'])
        ->expectsOutputToContain('scheme other than https')
        ->assertExitCode(1);
});

it('prints an error line and exits 1 when the configured signing key is rejected', function (): void {
    config()->set('dns.domain_connect.private_key', domainConnectFixture('test-ec.pem'));
    app()->forgetInstance(DnsConfig::class);

    $this->artisan('dns:domain-connect:discover', ['name' => 'acme.example'])
        ->expectsOutputToContain('RSA')
        ->assertExitCode(1);
});
