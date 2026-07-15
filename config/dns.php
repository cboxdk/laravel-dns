<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Resolver Transport
    |--------------------------------------------------------------------------
    |
    | How DNS queries leave your application. Two transports ship with the
    | package:
    |
    |   "socket" — the zero-dependency raw UDP/TCP resolver (default). It can
    |              target any nameserver, including a zone's own authoritative
    |              servers, which is what domain-ownership verification and
    |              propagation checks require.
    |   "doh"    — DNS over HTTPS (JSON) against a public provider. Convenient
    |              where outbound UDP/53 is blocked, but it can only ask a
    |              provider's recursive resolver, so it cannot answer
    |              authoritative or propagation queries.
    |
    */

    'resolver' => env('DNS_RESOLVER', 'socket'),

    /*
    |--------------------------------------------------------------------------
    | Default Nameserver (socket transport)
    |--------------------------------------------------------------------------
    |
    | The recursive resolver the socket transport talks to for ordinary
    | lookups. Authoritative reads discover and target a zone's own nameservers
    | regardless of this value.
    |
    */

    'nameserver' => env('DNS_NAMESERVER', '1.1.1.1'),

    /*
    |--------------------------------------------------------------------------
    | Query Timeout (seconds)
    |--------------------------------------------------------------------------
    |
    | The per-query socket / HTTP timeout, in seconds. Applies to both
    | transports.
    |
    */

    'timeout' => (float) env('DNS_TIMEOUT', 3.0),

    /*
    |--------------------------------------------------------------------------
    | DNS-over-HTTPS Endpoint (doh transport)
    |--------------------------------------------------------------------------
    |
    | The JSON DoH endpoint used when "resolver" is "doh". Google and
    | Cloudflare both speak this API:
    |
    |   https://dns.google/resolve
    |   https://cloudflare-dns.com/dns-query
    |
    */

    'doh_endpoint' => env('DNS_DOH_ENDPOINT', 'https://dns.google/resolve'),

    /*
    |--------------------------------------------------------------------------
    | Ownership-Challenge Prefix
    |--------------------------------------------------------------------------
    |
    | The label prefixed to a domain for the verification TXT record. With the
    | default, a user proves ownership of "example.com" by publishing the token
    | at "_cbox-challenge.example.com". Change it to un-brand the record
    | (e.g. "_myapp-challenge").
    |
    */

    'challenge_prefix' => env('DNS_CHALLENGE_PREFIX', '_cbox-challenge'),

    /*
    |--------------------------------------------------------------------------
    | Allow Non-Public Nameservers (SSRF guard)
    |--------------------------------------------------------------------------
    |
    | Authoritative reads refuse to connect to LAN / loopback / reserved
    | nameserver IPs by default, so a hostile zone cannot point its NS records
    | at an internal address and turn a lookup into a server-side request
    | forgery probe. Leave this off in production. Enable it only for local
    | testing against private resolvers you control.
    |
    */

    'allow_non_public_nameservers' => (bool) env('DNS_ALLOW_NON_PUBLIC_NAMESERVERS', false),

];
