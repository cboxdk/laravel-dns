<?php

declare(strict_types=1);

namespace Cbox\LaravelDns;

use Cbox\Dns\Contracts\Resolver;
use Cbox\Dns\Dns;
use Cbox\Dns\DomainConnect\Contracts\Signer;
use Cbox\Dns\DomainConnect\Contracts\Transport;
use Cbox\Dns\DomainConnect\Discoverer;
use Cbox\Dns\DomainConnect\DomainConnect;
use Cbox\Dns\DomainConnect\Signers\OpenSslRs256Signer;
use Cbox\Dns\DomainConnect\SyncUrlBuilder;
use Cbox\Dns\DomainConnect\Transports\StreamTransport;
use Cbox\Dns\DomainConnect\ZoneLocator;
use Cbox\Dns\Resolvers\HttpsResolver;
use Cbox\Dns\Resolvers\SocketResolver;
use Cbox\LaravelDns\Commands\DnsDiagnoseCommand;
use Cbox\LaravelDns\Commands\DnsDnssecCommand;
use Cbox\LaravelDns\Commands\DnsLookupCommand;
use Cbox\LaravelDns\Commands\DnsPropagationCommand;
use Cbox\LaravelDns\Commands\DnsVerifyCommand;
use Cbox\LaravelDns\Commands\DomainConnectDiscoverCommand;
use Cbox\LaravelDns\Commands\DomainConnectKeysCommand;
use Cbox\LaravelDns\Commands\DomainConnectUrlCommand;
use Cbox\LaravelDns\Config\DnsConfig;
use Cbox\LaravelDns\DomainConnect\ConfiguredSyncUrlBuilder;
use Cbox\LaravelDns\DomainConnect\RefusingSigner;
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
                : new SocketResolver($config->nameserver, $config->timeout, tcp: $config->usesTcp());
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

        $this->registerDomainConnect();
    }

    /**
     * The Domain Connect services, built from the `dns.domain_connect` block over
     * the same resolver and SSRF posture as the DNS front door.
     */
    private function registerDomainConnect(): void
    {
        $this->app->singleton(Transport::class, function (Application $app): Transport {
            return new StreamTransport($app->make(DnsConfig::class)->domainConnect->httpTimeout);
        });

        // Without a key, discovery and checks still work; only signing refuses.
        $this->app->singleton(Signer::class, function (Application $app): Signer {
            $config = $app->make(DnsConfig::class)->domainConnect;
            $privateKey = $config->privateKey;

            return $config->canSign() && $privateKey !== null
                ? new OpenSslRs256Signer($privateKey)
                : new RefusingSigner;
        });

        $this->app->singleton(ZoneLocator::class, function (Application $app): ZoneLocator {
            return new ZoneLocator($app->make(Resolver::class));
        });

        $this->app->singleton(Discoverer::class, function (Application $app): Discoverer {
            return new Discoverer(
                $app->make(Resolver::class),
                $app->make(Transport::class),
                $app->make(ZoneLocator::class),
                allowNonPublicHosts: $app->make(DnsConfig::class)->allowNonPublicNameservers,
            );
        });

        // Apply URLs are only built for templates published under our own provider id.
        $this->app->singleton(SyncUrlBuilder::class, function (Application $app): SyncUrlBuilder {
            $config = $app->make(DnsConfig::class)->domainConnect;

            return new ConfiguredSyncUrlBuilder($app->make(Signer::class), $config->keyHost, $config->providerId);
        });

        $this->app->singleton(DomainConnect::class, function (Application $app): DomainConnect {
            return new DomainConnect(
                $app->make(Discoverer::class),
                $app->make(SyncUrlBuilder::class),
                $app->make(Resolver::class),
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
                DomainConnectDiscoverCommand::class,
                DomainConnectKeysCommand::class,
                DomainConnectUrlCommand::class,
            ]);
        }
    }
}
