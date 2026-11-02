<?php

declare(strict_types=1);

use Cbox\Dns\Contracts\Resolver;
use Cbox\Dns\DomainConnect\ApplyRequest;
use Cbox\Dns\DomainConnect\Contracts\Transport;
use Cbox\Dns\DomainConnect\Template;
use Cbox\Dns\Enums\RecordType;
use Cbox\Dns\ValueObjects\DnsRecord;
use Cbox\LaravelDns\Facades\DomainConnect;

it('lets a host test stub a provider and assert the url it would redirect to', function (): void {
    $template = Template::fromJson(domainConnectFixture('cbox.dk.engage-sending.json'));

    $this->stubZone('acme.example', ['ns1.acme.example' => '192.0.2.1']);
    $this->fakeDns()->stubRecords('acme.example', RecordType::SOA, [new DnsRecord(RecordType::SOA, 'acme.example', 'ns1. host. 1 1 1 1 1')])
        ->stub('_domainconnect.acme.example', RecordType::TXT, ['dc.example'])->stub('dc.example', RecordType::A, ['203.0.113.1']);
    $this->fakeDomainConnect()
        ->stub('https://dc.example/v2/acme.example/settings', 200, ['providerId' => 'p', 'providerName' => 'P', 'urlSyncUX' => 'https://dc.example', 'urlAPI' => 'https://dc.example/api'])
        ->stub('https://dc.example/api/v2/domainTemplates/providers/cbox.dk/services/engage-sending', 200, '');
    config()->set('dns.domain_connect.provider_id', 'cbox.dk');

    $discovery = DomainConnect::discover('acme.example', $template);
    expect($discovery->supportsTemplate())->toBeTrue()
        ->and(DomainConnect::applyUrl(new ApplyRequest($template, $discovery->zone, ['mx' => 'm', 'dkim' => 'k']), $discovery->settings))->toEndWith('&sig=ZmFrZS1zaWc%3D&key=_dcpubkeyv1')
        ->and($this->fakeSigner()->signed())->toHaveCount(1);
});

it('shares one FakeResolver and FakeTransport when fakeDns() is called first', function (): void {
    $resolver = $this->fakeDns();
    $transport = $this->fakeDomainConnect();

    expect(app(Resolver::class))->toBe($resolver)->toBe($this->fakeDns())
        ->and($this->fakeDomainConnect())->toBe($transport)->toBe(app(Transport::class));
});

it('shares one FakeResolver and FakeTransport when fakeDomainConnect() is called first', function (): void {
    $transport = $this->fakeDomainConnect();
    $resolver = $this->fakeDns();

    expect(app(Resolver::class))->toBe($resolver)->toBe($this->fakeDns())
        ->and($this->fakeDomainConnect())->toBe($transport)->toBe(app(Transport::class));
});

it('replaces a facade instance resolved before fakeDomainConnect()', function (): void {
    DomainConnect::outcome([]);
    $real = DomainConnect::getFacadeRoot();

    $this->stubZone('acme.example', ['ns1.acme.example' => '192.0.2.1']);
    $this->fakeDns()->stubRecords('acme.example', RecordType::SOA, [new DnsRecord(RecordType::SOA, 'acme.example', 'ns1. host. 1 1 1 1 1')])
        ->stub('_domainconnect.acme.example', RecordType::TXT, ['dc.example'])->stub('dc.example', RecordType::A, ['203.0.113.1']);
    $this->fakeDomainConnect()
        ->stub('https://dc.example/v2/acme.example/settings', 200, ['providerId' => 'p', 'providerName' => 'P', 'urlSyncUX' => 'https://dc.example', 'urlAPI' => 'https://dc.example/api']);

    DomainConnect::discover('acme.example');

    expect(DomainConnect::getFacadeRoot())->not->toBe($real)
        ->and(app(Transport::class)->requests())->toContain('https://dc.example/v2/acme.example/settings');
});
