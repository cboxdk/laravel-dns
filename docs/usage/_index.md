---
title: Usage
weight: 20
description: The Dns facade, the Artisan commands, and the validation rules.
---

# Usage

Three entry points expose the DNS engine to your application:

- [Facade](facade.md) — `Dns::lookup()`, `verifyDomain()`, `diagnose()`,
  `dnssec()`, and the rest of the front door.
- [Artisan commands](commands.md) — `dns:lookup`, `dns:verify`, `dns:diagnose`,
  `dns:propagation`, `dns:dnssec`.
- [Validation rules](validation-rules.md) — `DnsRecordExists` and
  `DomainVerified` for form fields.

All three resolve the same container-bound `Cbox\Dns\Dns` instance, so they share
the configured transport, challenge prefix, and SSRF posture.
