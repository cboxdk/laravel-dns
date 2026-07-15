---
title: Configuration
weight: 30
description: The dns config file — transports, nameserver, timeout, challenge prefix, and the SSRF guard.
---

# Configuration

The package works with zero configuration. Publish `config/dns.php` to tune it:

```bash
php artisan vendor:publish --tag="dns-config"
```

- [Reference](reference.md) — every key, its env var, default, and meaning.
