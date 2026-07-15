# Changelog

All notable changes to `cboxdk/laravel-dns` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - 2026-07-15

### Added

- Laravel integration for the framework-agnostic [`cboxdk/dns`](https://github.com/cboxdk/dns) engine.
- Service provider that binds the `Cbox\Dns\Dns` front door and the core `Cbox\Dns\Contracts\Resolver` as container singletons, built from `config/dns.php`.
- Publishable `config/dns.php` with `socket` (default) and `doh` transports, nameserver, timeout, DoH endpoint, challenge prefix, and an SSRF-guarded non-public-nameserver toggle.
- `Dns` facade with typed `@method` docblocks proxying the core (`lookup`, `follow`, `verifyDomain`, `challengeHost`, `checkPropagation`, `diagnose`, `dnssec`, `trace`, …).
- Artisan commands: `dns:lookup`, `dns:verify`, `dns:diagnose`, `dns:propagation`, and `dns:dnssec`.
- Validation rules: `DnsRecordExists` and `DomainVerified`.
- `Cbox\LaravelDns\Testing\InteractsWithDns` trait for host applications to drive the facade, commands, and rules against an in-memory fake resolver with zero network I/O.
