<?php

declare(strict_types=1);

use Cbox\Dns\DomainConnect\ApplyRequest;
use Cbox\Dns\DomainConnect\Contracts\Signer;
use Cbox\Dns\DomainConnect\DomainConnect;
use Cbox\Dns\DomainConnect\ProviderSettings;
use Cbox\Dns\DomainConnect\Signers\OpenSslRs256Signer;
use Cbox\Dns\DomainConnect\Template;
use Cbox\Dns\DomainConnect\Testing\FakeSigner;
use Cbox\Dns\DomainConnect\Zone;
use Cbox\LaravelDns\Config\DnsConfig;

function domainConnectFixture(string $name): string
{
    $contents = file_get_contents(__DIR__.'/../../Fixtures/domain-connect/'.$name);

    if ($contents === false) {
        throw new RuntimeException("Missing the Domain Connect fixture [{$name}].");
    }

    return $contents;
}

function engageApplyRequest(): ApplyRequest
{
    return new ApplyRequest(
        Template::fromJson(domainConnectFixture('cbox.dk.engage-sending.json')),
        Zone::of('acme.example'),
        ['mx' => 'feedback-smtp.eu-west-1.amazonses.com', 'dkim' => 'MIGf'],
    );
}

function cloudflareSettings(): ProviderSettings
{
    return new ProviderSettings('cloudflare.com', 'Cloudflare', urlSyncUX: 'https://dc.cloudflare.example');
}

it('binds a refusing signer when no key is configured', function (): void {
    expect(fn () => app(Signer::class)->sign('x'))->toThrow(RuntimeException::class, 'DNS_DOMAIN_CONNECT_PRIVATE_KEY');
});

it('binds the OpenSSL signer when a key is configured and refuses a non-RSA key', function (): void {
    config()->set('dns.domain_connect.private_key', domainConnectFixture('test-private.pem'));
    expect(app(Signer::class))->toBeInstanceOf(OpenSslRs256Signer::class);

    $this->app->forgetInstance(DnsConfig::class);
    $this->app->forgetInstance(Signer::class);
    config()->set('dns.domain_connect.private_key', domainConnectFixture('test-ec.pem'));
    expect(fn () => app(Signer::class))->toThrow(RuntimeException::class, 'RSA');
});

it('refuses to build an apply url when provider_id is unset', function (): void {
    $this->app->instance(Signer::class, new FakeSigner);

    expect(fn () => app(DomainConnect::class)->applyUrl(engageApplyRequest(), cloudflareSettings()))
        ->toThrow(RuntimeException::class, 'DNS_DOMAIN_CONNECT_PROVIDER_ID');
});

it('refuses to build an apply url when provider_id does not match the template', function (): void {
    config()->set('dns.domain_connect.provider_id', 'other.example');
    $this->app->instance(Signer::class, new FakeSigner);

    expect(fn () => app(DomainConnect::class)->applyUrl(engageApplyRequest(), cloudflareSettings()))
        ->toThrow(RuntimeException::class, 'DNS_DOMAIN_CONNECT_PROVIDER_ID');
});

it('builds a signed apply url when provider_id matches the template', function (): void {
    config()->set('dns.domain_connect.provider_id', 'cbox.dk');
    config()->set('dns.domain_connect.key_host', '_dckey');
    $this->app->instance(Signer::class, new FakeSigner);

    $url = app(DomainConnect::class)->applyUrl(engageApplyRequest(), cloudflareSettings());

    expect($url)
        ->toStartWith('https://dc.cloudflare.example/v2/domainTemplates/providers/cbox.dk/services/engage-sending/apply?domain=acme.example')
        ->toEndWith('&sig='.rawurlencode(FakeSigner::SIGNATURE).'&key=_dckey');
});
