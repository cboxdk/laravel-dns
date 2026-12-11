<?php

declare(strict_types=1);

use Cbox\Dns\Contracts\Resolver;
use Cbox\Dns\Dns;
use Cbox\Dns\Resolvers\HttpsResolver;
use Cbox\Dns\Resolvers\SocketResolver;
use Cbox\LaravelDns\Config\DnsConfig;

it('binds the Dns front door as a singleton', function () {
    expect(app(Dns::class))
        ->toBeInstanceOf(Dns::class)
        ->and(app(Dns::class))->toBe(app(Dns::class));
});

it('binds the core Resolver contract to a socket resolver by default', function () {
    expect(app(Resolver::class))->toBeInstanceOf(SocketResolver::class);
});

it('publishes the config file with sane zero-config defaults', function () {
    expect(config('dns.resolver'))->toBe('socket')
        ->and(config('dns.nameserver'))->toBe('1.1.1.1')
        ->and(config('dns.challenge_prefix'))->toBe('_cbox-challenge')
        ->and(config('dns.allow_non_public_nameservers'))->toBeFalse();
});

it('asks over TCP only when the tcp transport is configured', function () {
    config()->set('dns.resolver', 'tcp');

    app()->forgetInstance(DnsConfig::class);
    app()->forgetInstance(Resolver::class);

    $resolver = app(Resolver::class);

    expect($resolver)->toBeInstanceOf(SocketResolver::class)
        ->and((new ReflectionProperty($resolver, 'tcp'))->getValue($resolver))->toBeTrue();
});

it('selects the DoH resolver when configured', function () {
    config()->set('dns.resolver', 'doh');
    config()->set('dns.doh_endpoint', HttpsResolver::CLOUDFLARE);

    app()->forgetInstance(DnsConfig::class);
    app()->forgetInstance(Resolver::class);
    app()->forgetInstance(Dns::class);

    expect(app(Resolver::class))->toBeInstanceOf(HttpsResolver::class)
        ->and(app(Dns::class)->resolver())->toBeInstanceOf(HttpsResolver::class);
});
