<?php

declare(strict_types=1);

use Cbox\Dns\DomainConnect\Testing\FakeTransport;
use Cbox\Dns\Enums\RecordType;
use Cbox\Dns\Testing\FakeResolver;
use Cbox\Dns\ValueObjects\DnsRecord;
use Illuminate\Support\Facades\Artisan;

beforeEach(function (): void {
    $this->templatePath = __DIR__.'/../../Fixtures/domain-connect/cbox.dk.engage-sending.json';
    $this->stubZone('acme.example', ['ns1.acme.example' => '192.0.2.1']);
    $this->fakeDns()->stubRecords('acme.example', RecordType::SOA, [new DnsRecord(RecordType::SOA, 'acme.example', 'ns1. host. 1 1 1 1 1')]);
    config()->set('dns.domain_connect.provider_id', 'cbox.dk');
});

function stubSyncProvider(FakeResolver $resolver, FakeTransport $transport): void
{
    $resolver->stub('_domainconnect.acme.example', RecordType::TXT, ['dc.example'])->stub('dc.example', RecordType::A, ['203.0.113.1']);
    $transport
        ->stub('https://dc.example/v2/acme.example/settings', 200, ['providerId' => 'p', 'providerName' => 'P', 'urlSyncUX' => 'https://dc.example', 'urlAPI' => 'https://dc.example/api'])
        ->stub('https://dc.example/api/v2/domainTemplates/providers/cbox.dk/services/engage-sending', 200, '');
}

it('builds a signed url from a template file and variables', function (): void {
    stubSyncProvider($this->fakeDns(), $this->fakeDomainConnect());

    $this->artisan('dns:domain-connect:url', ['template' => $this->templatePath, 'name' => 'acme.example', '--var' => ['mx=m', 'dkim=k']])
        ->expectsOutputToContain('/services/engage-sending/apply?domain=acme.example')
        ->assertExitCode(0);

    $exit = Artisan::call('dns:domain-connect:url', ['template' => $this->templatePath, 'name' => 'acme.example', '--var' => ['mx=m', 'dkim=k'], '--state' => 'xyz']);

    expect($exit)->toBe(0)
        ->and(Artisan::output())->toContain('state=xyz')->toEndWith("&sig=ZmFrZS1zaWc%3D&key=_dcpubkeyv1\n");
});

it('exits 1 when the provider does not offer the synchronous flow', function (): void {
    $this->fakeDomainConnect();

    $this->artisan('dns:domain-connect:url', ['template' => $this->templatePath, 'name' => 'acme.example', '--var' => ['mx=m', 'dkim=k']])
        ->expectsOutputToContain('provider does not offer the synchronous flow')
        ->assertExitCode(1);
});

it('exits 1 on a malformed --var', function (): void {
    stubSyncProvider($this->fakeDns(), $this->fakeDomainConnect());

    $this->artisan('dns:domain-connect:url', ['template' => $this->templatePath, 'name' => 'acme.example', '--var' => ['mx']])
        ->expectsOutputToContain('name=value')
        ->assertExitCode(1);
});

it('exits 1 when the template file is missing', function (): void {
    $this->fakeDomainConnect();

    $this->artisan('dns:domain-connect:url', ['template' => '/nonexistent/template.json', 'name' => 'acme.example'])
        ->expectsOutputToContain('/nonexistent/template.json')
        ->assertExitCode(1);
});

it('exits 1 with the message when the apply request is invalid', function (): void {
    stubSyncProvider($this->fakeDns(), $this->fakeDomainConnect());

    $this->artisan('dns:domain-connect:url', ['template' => $this->templatePath, 'name' => 'acme.example', '--var' => ['mx=m']])
        ->expectsOutputToContain('dkim')
        ->assertExitCode(1);
});
