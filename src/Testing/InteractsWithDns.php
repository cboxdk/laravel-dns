<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Testing;

use Cbox\Dns\Contracts\Resolver;
use Cbox\Dns\Dns;
use Cbox\Dns\DomainConnect\Contracts\Signer;
use Cbox\Dns\DomainConnect\Contracts\Transport;
use Cbox\Dns\DomainConnect\Discoverer;
use Cbox\Dns\DomainConnect\DomainConnect;
use Cbox\Dns\DomainConnect\SyncUrlBuilder;
use Cbox\Dns\DomainConnect\Testing\FakeSigner;
use Cbox\Dns\DomainConnect\Testing\FakeTransport;
use Cbox\Dns\DomainConnect\ZoneLocator;
use Cbox\Dns\Enums\RecordType;
use Cbox\Dns\Testing\FakeResolver;
use Cbox\LaravelDns\Config\DnsConfig;
use Cbox\LaravelDns\Facades\DomainConnect as DomainConnectFacade;
use Illuminate\Contracts\Foundation\Application;
use LogicException;

/**
 * Drop this into a host application's `TestCase` to swap the container's DNS
 * bindings for an in-memory {@see FakeResolver}, so the facade, commands, and
 * validation rules resolve stubbed records with zero network I/O.
 *
 *     use Cbox\LaravelDns\Testing\InteractsWithDns;
 *
 *     $this->fakeDns()->stub('example.com', RecordType::MX, ['mail.example.com']);
 *
 *     Dns::lookup('example.com', RecordType::MX); // -> the stub
 *
 * Non-public nameserver IPs are permitted on the faked facade so tests can use
 * documentation / LAN addresses for stubbed authoritative servers.
 */
trait InteractsWithDns
{
    protected ?FakeResolver $fakeResolver = null;

    protected ?FakeTransport $fakeTransport = null;

    protected ?FakeSigner $fakeSigner = null;

    /**
     * Bind (once per test) a {@see FakeResolver} into the container as the
     * {@see Resolver} contract and rebuild the {@see Dns} singleton over it,
     * returning the fake so records can be stubbed and queries asserted.
     */
    protected function fakeDns(): FakeResolver
    {
        if ($this->fakeResolver !== null) {
            return $this->fakeResolver;
        }

        $fake = new FakeResolver;

        /** @var Application $app */
        $app = $this->app;

        $challengePrefix = config('dns.challenge_prefix', '_cbox-challenge');
        $challengePrefix = is_string($challengePrefix) ? $challengePrefix : '_cbox-challenge';

        $app->instance(Resolver::class, $fake);
        $app->instance(Dns::class, new Dns($fake, $challengePrefix, allowNonPublicNameservers: true));

        return $this->fakeResolver = $fake;
    }

    /**
     * Stub a zone's authoritative delegation — its NS records and each
     * nameserver's A address — so an authoritative read has a server to target.
     *
     * @param  array<string, string>  $nameservers  NS hostname => its A address
     */
    protected function stubZone(string $zone, array $nameservers): FakeResolver
    {
        $fake = $this->fakeDns();
        $fake->stub($zone, RecordType::NS, array_keys($nameservers));

        foreach ($nameservers as $host => $address) {
            $fake->stub($host, RecordType::A, [$address]);
        }

        return $fake;
    }

    /**
     * Fake Domain Connect (once per test): bind a {@see FakeTransport} as the
     * {@see Transport} and a {@see FakeSigner} as the {@see Signer}, share
     * {@see self::fakeDns()}'s resolver, and allow non-public provider hosts, so
     * discovery and apply URLs run with zero network I/O. Returns the transport
     * so provider settings and template-support URLs can be stubbed.
     *
     *     $this->fakeDomainConnect()->stub('https://dc.example/v2/acme.example/settings', 200, [...]);
     *
     * The real {@see Discoverer}, {@see SyncUrlBuilder} and {@see DomainConnect}
     * are rebuilt lazily from the container on first use, so `dns.*` config set
     * after this call (a provider id, a key host) still takes effect. A test that
     * resolved {@see DomainConnect} before changing config must forget those
     * instances itself.
     */
    protected function fakeDomainConnect(): FakeTransport
    {
        if ($this->fakeTransport !== null) {
            return $this->fakeTransport;
        }

        $this->fakeDns();

        /** @var Application $app */
        $app = $this->app;

        $transport = new FakeTransport;
        $this->fakeSigner = new FakeSigner;

        $app->instance(Transport::class, $transport);
        $app->instance(Signer::class, $this->fakeSigner);

        config(['dns.allow_non_public_nameservers' => true]);

        foreach ([DnsConfig::class, ZoneLocator::class, Discoverer::class, SyncUrlBuilder::class, DomainConnect::class] as $abstract) {
            $app->forgetInstance($abstract);
        }

        DomainConnectFacade::clearResolvedInstance(DomainConnect::class);

        return $this->fakeTransport = $transport;
    }

    /**
     * The {@see FakeSigner} bound by {@see self::fakeDomainConnect()} (faking
     * Domain Connect first if needed), to assert what was signed.
     */
    protected function fakeSigner(): FakeSigner
    {
        if ($this->fakeSigner === null) {
            $this->fakeDomainConnect();
        }

        return $this->fakeSigner ?? throw new LogicException('fakeDomainConnect() did not bind a FakeSigner.');
    }
}
