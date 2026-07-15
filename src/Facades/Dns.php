<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Facades;

use Illuminate\Support\Facades\Facade;

/**
 * Facade over the configured {@see \Cbox\Dns\Dns} front door — resolved from the
 * container, so it honours the transport, challenge prefix, and SSRF posture set
 * in `config/dns.php`.
 *
 * @method static \Cbox\Dns\ValueObjects\DnsResponse lookup(string $host, \Cbox\Dns\Enums\RecordType $type)
 * @method static \Cbox\Dns\Resolution\ResolvedChain follow(string $host, \Cbox\Dns\Enums\RecordType $type)
 * @method static bool verifyDomain(string $domain, string $token)
 * @method static string challengeHost(string $domain)
 * @method static \Cbox\Dns\Propagation\PropagationReport checkPropagation(string $host, \Cbox\Dns\Enums\RecordType $type, string $zone, list<string>|null $publicNameservers = null)
 * @method static \Cbox\Dns\Propagation\PropagationReport checkPropagationAcrossProviders(string $host, \Cbox\Dns\Enums\RecordType $type, string $zone)
 * @method static \Cbox\Dns\Spf\SpfEvaluation spf(string $domain)
 * @method static \Cbox\Dns\Diagnostics\Report diagnose(string $domain)
 * @method static \Cbox\Dns\Diagnostics\Report diagnoseWith(string $domain, list<\Cbox\Dns\Diagnostics\Contracts\Check> $checks)
 * @method static \Cbox\Dns\Contracts\Resolver resolver()
 * @method static \Cbox\Dns\Resolvers\AuthoritativeResolver authoritative()
 * @method static \Cbox\Dns\Dnssec\DnssecValidator dnssec()
 * @method static \Cbox\Dns\Tracing\DelegationTrace trace(string $name, \Cbox\Dns\Enums\RecordType $type = \Cbox\Dns\Enums\RecordType::NS)
 * @method static \Cbox\Dns\Tracing\DelegationTrace traceReverse(string $ip)
 *
 * @see \Cbox\Dns\Dns
 */
class Dns extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Cbox\Dns\Dns::class;
    }
}
