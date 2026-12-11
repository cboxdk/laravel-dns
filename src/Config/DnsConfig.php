<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Config;

/**
 * A typed, immutable view of the `dns` config file. Reading and coercing every
 * key in one place keeps the service provider free of `config()` calls and gives
 * the container a single, analysable source of truth for how the resolver and
 * facade are wired.
 */
readonly class DnsConfig
{
    public function __construct(
        public string $resolver,
        public string $nameserver,
        public float $timeout,
        public string $dohEndpoint,
        public string $challengePrefix,
        public bool $allowNonPublicNameservers,
        public DomainConnectConfig $domainConnect = new DomainConnectConfig(null, null, '_dcpubkeyv1', 5.0),
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            resolver: self::string('dns.resolver', 'socket'),
            nameserver: self::string('dns.nameserver', '1.1.1.1'),
            timeout: self::float('dns.timeout', 3.0),
            dohEndpoint: self::string('dns.doh_endpoint', 'https://dns.google/resolve'),
            challengePrefix: self::string('dns.challenge_prefix', '_cbox-challenge'),
            allowNonPublicNameservers: (bool) config('dns.allow_non_public_nameservers', false),
            domainConnect: DomainConnectConfig::fromConfig(),
        );
    }

    /**
     * Whether the configured transport is DNS-over-HTTPS.
     */
    public function usesDoh(): bool
    {
        return strtolower($this->resolver) === 'doh';
    }

    /**
     * Whether the socket transport asks over TCP only.
     */
    public function usesTcp(): bool
    {
        return strtolower($this->resolver) === 'tcp';
    }

    private static function string(string $key, string $default): string
    {
        $value = config($key, $default);

        return is_string($value) && $value !== '' ? $value : $default;
    }

    private static function float(string $key, float $default): float
    {
        $value = config($key, $default);

        return is_numeric($value) ? (float) $value : $default;
    }
}
