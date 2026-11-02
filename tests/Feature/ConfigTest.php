<?php

declare(strict_types=1);

use Cbox\LaravelDns\Config\DnsConfig;
use Cbox\LaravelDns\Config\DomainConnectConfig;

it('reads the domain_connect block with defaults', function (): void {
    $config = app(DnsConfig::class)->domainConnect;

    expect($config->providerId)->toBeNull()
        ->and($config->keyHost)->toBe('_dcpubkeyv1')
        ->and($config->httpTimeout)->toBe(5.0)
        ->and($config->canSign())->toBeFalse();
});

it('restores newlines in a private key given with \n escapes', function (): void {
    config()->set('dns.domain_connect.private_key', '-----BEGIN PRIVATE KEY-----\\nabc\\n-----END PRIVATE KEY-----');

    expect(DomainConnectConfig::fromConfig()->privateKey)
        ->toBe("-----BEGIN PRIVATE KEY-----\nabc\n-----END PRIVATE KEY-----");
});

it('still constructs DnsConfig without the domain connect block', function (): void {
    $config = new DnsConfig('socket', '1.1.1.1', 3.0, 'https://dns.google/resolve', '_cbox-challenge', false);

    expect($config->domainConnect->keyHost)->toBe('_dcpubkeyv1')
        ->and($config->domainConnect->canSign())->toBeFalse();
});
