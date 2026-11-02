---
title: Testing
weight: 40
description: Drive the facade, commands, and rules against an in-memory fake resolver with no network.
---

# Testing

The package ships a Laravel-aware testing trait so a host application can assert
DNS behaviour with zero network I/O.

- [Fake resolver](fake-resolver.md) — the `InteractsWithDns` trait, stubbing
  records, and asserting queries.
- [Fake Domain Connect](fake-domain-connect.md) — `fakeDomainConnect()` and
  `fakeSigner()` for the Domain Connect flow.
