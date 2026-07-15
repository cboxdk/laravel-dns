# Security Policy

## Reporting a Vulnerability

Please report security vulnerabilities through GitHub's
[Private Vulnerability Reporting](https://docs.github.com/en/code-security/security-advisories/guidance-on-reporting-and-writing-information-about-vulnerabilities/privately-reporting-a-security-vulnerability)
on this repository (the **Security** tab → **Report a vulnerability**).

Please do not open a public issue for a suspected vulnerability. We will
acknowledge your report and work with you on a fix and coordinated disclosure on
a best-effort basis.

## Scope

This package is the **Laravel integration layer** over the framework-agnostic
[`cboxdk/dns`](https://github.com/cboxdk/dns) engine. It wires that engine into
the container, a facade, Artisan commands, and validation rules.

The DNS protocol handling, domain-ownership verification, and DNSSEC chain
validation — including the security posture around them (spoofing resistance,
the SSRF address filter on authoritative reads, and DNSSEC deny-by-default) —
live in `cboxdk/dns`. Report issues in that behaviour against the
[`cboxdk/dns`](https://github.com/cboxdk/dns) repository; report issues in the
Laravel wiring (config binding, command/rule/facade behaviour) here.

## Configuration Note

Authoritative reads refuse LAN / loopback / reserved nameserver IPs by default
to prevent server-side request forgery. The `dns.allow_non_public_nameservers`
config key lifts that filter and is intended only for local testing against
private resolvers you control. Leave it off in production.
