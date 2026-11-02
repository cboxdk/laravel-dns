<?php

declare(strict_types=1);

namespace Cbox\LaravelDns\Config;

/**
 * A typed, immutable view of the `dns.domain_connect` config block: who we are
 * as a Domain Connect service provider and the key used to sign apply URLs.
 */
readonly class DomainConnectConfig
{
    public function __construct(
        public ?string $providerId,
        public ?string $privateKey,
        public string $keyHost,
        public float $httpTimeout,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            providerId: self::nullableString('dns.domain_connect.provider_id'),
            privateKey: self::privateKey(),
            keyHost: self::nullableString('dns.domain_connect.key_host') ?? '_dcpubkeyv1',
            httpTimeout: self::float('dns.domain_connect.http_timeout', 5.0),
        );
    }

    /**
     * Whether a private key is configured, so apply URLs can be signed.
     */
    public function canSign(): bool
    {
        return $this->privateKey !== null;
    }

    private static function privateKey(): ?string
    {
        $value = self::nullableString('dns.domain_connect.private_key');

        // Env files cannot carry multi-line PEMs, so literal "\n" sequences stand in for newlines.
        return $value === null ? null : str_replace('\n', "\n", $value);
    }

    private static function nullableString(string $key): ?string
    {
        $value = config($key);

        return is_string($value) && $value !== '' ? $value : null;
    }

    private static function float(string $key, float $default): float
    {
        $value = config($key, $default);

        return is_numeric($value) ? (float) $value : $default;
    }
}
