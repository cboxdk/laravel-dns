<?php

declare(strict_types=1);

use Cbox\Dns\DomainConnect\Contracts\Signer;
use Cbox\Dns\DomainConnect\DomainConnect;
use Cbox\Dns\DomainConnect\Signers\OpenSslRs256Signer;
use Cbox\Dns\DomainConnect\Testing\FakeSigner;
use Cbox\LaravelDns\Config\DnsConfig;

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
