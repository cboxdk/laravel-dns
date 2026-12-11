# Changelog

All notable changes to `cboxdk/laravel-dns` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.2.0] - 2026-12-11

### Added

- `DNS_RESOLVER=tcp`: the socket resolver asks over TCP only, for networks whose firewall drops UDP replies from port 53. Needs `cboxdk/dns` 1.2.

### Changed

- Requires `cboxdk/dns` `^1.2`.

## [1.1.0] - 2026-11-02

### Added

- `dns.domain_connect` config block (`provider_id`, `private_key`, `key_host`, `http_timeout`) with matching `DNS_DOMAIN_CONNECT_*` env vars.
- Container bindings for the Domain Connect `Transport`, `Signer`, `ZoneLocator`, `Discoverer`, `SyncUrlBuilder`, and `DomainConnect` front door, and the `DomainConnect` facade.
- Artisan commands: `dns:domain-connect:discover`, `dns:domain-connect:keys`, and `dns:domain-connect:url`.
- `fakeDomainConnect()` and `fakeSigner()` on the `InteractsWithDns` testing trait.
- `DomainConnect` facade alias registered through Laravel package discovery.
- `DnsConfig` constructor takes an optional trailing `domainConnect` parameter (a `DomainConnectConfig`); it defaults to no provider id, no key, `_dcpubkeyv1`, and a 5 second timeout, so existing `new DnsConfig(...)` calls keep working.

### Changed

- Requires `cboxdk/dns` `^1.1`, which ships the Domain Connect module.

## [1.0.0] - 2026-09-02

Stable release, alongside `cboxdk/dns` v1.0.0.

### Changed

- Requires `cboxdk/dns` `^1.0`. The engine's API is now under semantic
  versioning, so this package no longer has to track 0.x minors that Composer's
  caret treats as breaking.
- The public API is covered by semantic versioning. Breaking changes require a
  2.0.0, so consumers can depend on `^1.0`.
- Regenerated `sbom.json` against current dependency versions.

## [0.1.0] - 2026-07-15

### Added

- Laravel integration for the framework-agnostic [`cboxdk/dns`](https://github.com/cboxdk/dns) engine.
- Service provider that binds the `Cbox\Dns\Dns` front door and the core `Cbox\Dns\Contracts\Resolver` as container singletons, built from `config/dns.php`.
- Publishable `config/dns.php` with `socket` (default) and `doh` transports, nameserver, timeout, DoH endpoint, challenge prefix, and an SSRF-guarded non-public-nameserver toggle.
- `Dns` facade with typed `@method` docblocks proxying the core (`lookup`, `follow`, `verifyDomain`, `challengeHost`, `checkPropagation`, `diagnose`, `dnssec`, `trace`, …).
- Artisan commands: `dns:lookup`, `dns:verify`, `dns:diagnose`, `dns:propagation`, and `dns:dnssec`.
- Validation rules: `DnsRecordExists` and `DomainVerified`.
- `Cbox\LaravelDns\Testing\InteractsWithDns` trait for host applications to drive the facade, commands, and rules against an in-memory fake resolver with zero network I/O.
