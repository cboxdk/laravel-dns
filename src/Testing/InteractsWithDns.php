<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Testing;

use Cbox\Dns\Contracts\Resolver;
use Cbox\Dns\Dns;
use Cbox\Dns\Enums\RecordType;
use Cbox\Dns\Testing\FakeResolver;
use Illuminate\Contracts\Foundation\Application;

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
}
