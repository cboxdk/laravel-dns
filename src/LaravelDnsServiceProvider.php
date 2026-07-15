<?php

declare(strict_types=1);

namespace Cbox\LaravelDns;

use Cbox\Dns\Contracts\Resolver;
use Cbox\Dns\Dns;
use Cbox\Dns\Resolvers\HttpsResolver;
use Cbox\Dns\Resolvers\SocketResolver;
use Cbox\LaravelDns\Commands\DnsDiagnoseCommand;
use Cbox\LaravelDns\Commands\DnsDnssecCommand;
use Cbox\LaravelDns\Commands\DnsLookupCommand;
use Cbox\LaravelDns\Commands\DnsPropagationCommand;
use Cbox\LaravelDns\Commands\DnsVerifyCommand;
use Cbox\LaravelDns\Config\DnsConfig;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;

final class LaravelDnsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/dns.php', 'dns');

        $this->app->singleton(DnsConfig::class, static fn (): DnsConfig => DnsConfig::fromConfig());

        // The chosen transport, bound to the core Resolver contract so a host can
        // inject `Cbox\Dns\Contracts\Resolver` directly and get the configured one.
        $this->app->singleton(Resolver::class, function (Application $app): Resolver {
            $config = $app->make(DnsConfig::class);

            return $config->usesDoh()
                ? new HttpsResolver($config->dohEndpoint, timeout: $config->timeout)
                : new SocketResolver($config->nameserver, $config->timeout);
        });

        // The front door, built over the chosen resolver with the configured
        // challenge prefix and SSRF posture.
        $this->app->singleton(Dns::class, function (Application $app): Dns {
            $config = $app->make(DnsConfig::class);

            return new Dns(
                $app->make(Resolver::class),
                $config->challengePrefix,
                $config->allowNonPublicNameservers,
            );
        });
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/dns.php' => $this->app->configPath('dns.php'),
            ], 'dns-config');

            $this->commands([
                DnsLookupCommand::class,
                DnsVerifyCommand::class,
                DnsDiagnoseCommand::class,
                DnsPropagationCommand::class,
                DnsDnssecCommand::class,
            ]);
        }
    }
}
