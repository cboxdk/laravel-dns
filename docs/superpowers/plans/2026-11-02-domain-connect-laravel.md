# Domain Connect wiring (`cboxdk/laravel-dns`) Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Expose the `cboxdk/dns` Domain Connect module in Laravel: config, container bindings, a facade, three Artisan commands, and a test trait, so an app can discover, build a signed apply URL, and check records with no code of its own beyond the route.

**Architecture:** A typed `DomainConnectConfig` read once from `config/dns.php`; the service provider binds `Transport`, `Signer` (OpenSSL when a key is configured, otherwise a signer that refuses with the env key in the message), `ZoneLocator`, `Discoverer`, `SyncUrlBuilder` and the `DomainConnect` front door as singletons; a `DomainConnect` facade proxies the front door. Commands are thin wrappers that print what the front door returns.

**Tech Stack:** PHP 8.4, Laravel 12/13 (`illuminate/*: ^12.0 || ^13.0`), Orchestra Testbench 10/11, Pest, larastan level max, Pint.

**Spec:** `../dns/docs/superpowers/specs/2026-11-02-domain-connect-design.md` (the spec lives in the `dns` repo).

**Plan 2 of 3.** Requires plan 1 (`cboxdk/dns` with the `DomainConnect` module) released; bump the `cboxdk/dns` constraint to the minor that ships it (`^1.1`).

## Global Constraints

- Library tier: no UI, no routes, no views, no telemetry, no third-party runtime dependencies.
- Constraints: `"cboxdk/dns": "^1.1"` (verify the released version on Packagist first), `illuminate/*` `^12.0 || ^13.0`; CI matrix PHP 8.4/8.5 × both Laravel majors.
- Config keys and env names exactly as the spec: `dns.domain_connect.provider_id` (`DNS_DOMAIN_CONNECT_PROVIDER_ID`, default null), `private_key` (`DNS_DOMAIN_CONNECT_PRIVATE_KEY`, default null, PEM with `\n` escapes allowed), `key_host` (`DNS_DOMAIN_CONNECT_KEY_HOST`, default `_dcpubkeyv1`), `http_timeout` (`DNS_DOMAIN_CONNECT_TIMEOUT`, default `5.0`).
- Facade is `Cbox\LaravelDns\Facades\DomainConnect` (a second facade, not `Dns::domainConnect()`, because the front door needs the configured signer and transport, which the container owns).
- Commands: `dns:domain-connect:discover`, `dns:domain-connect:keys`, `dns:domain-connect:url`; they extend `Illuminate\Console\Command` (the existing arch test enforces it).
- PHPStan level max, no ignores. Pint. `composer qa` green before each commit.
- Docs: `docs/domain-connect/_index.md` + `usage.md`, frontmatter on both; `docs/configuration/reference.md` gains the four keys; `docs/testing/` gains the trait.

## Review Focus

- A private key provided through env with literal `\n` sequences instead of newlines: `DomainConnectConfig` must unescape them before the signer sees the PEM. Test in Task 1.
- A private key that is a valid PEM but not RSA (e.g. an EC key): the signer must throw at bind time with a clear message, not produce a wrong-algorithm signature. Test in Task 2.
- `dns:domain-connect:keys --verify` when the live TXT has the chunks in a different order than printed: must still report a match. Test in Task 4.
- An app that calls the facade with no `provider_id` configured: `applyUrl()` must throw naming `DNS_DOMAIN_CONNECT_PROVIDER_ID` rather than build a URL for provider `""`. Test in Task 2.
- `fakeDomainConnect()` called after `fakeDns()` in the same test: both must share the same `FakeResolver`. Test in Task 3.

---

### Task 1: Config

**Files:**
- Modify: `config/dns.php` (append a `domain_connect` block with the four keys and a comment block in the file's style), `src/Config/DnsConfig.php` (add `public DomainConnectConfig $domainConnect`, built in `fromConfig()`)
- Create: `src/Config/DomainConnectConfig.php`
- Test: `tests/Feature/ConfigTest.php`

**Interfaces:**
- Produces: `readonly class DomainConnectConfig { __construct(public ?string $providerId, public ?string $privateKey /* PEM, newlines restored */, public string $keyHost, public float $httpTimeout); static fromConfig(): self; canSign(): bool /* privateKey !== null */ }`

- [ ] **Step 1: Write the failing tests**

```php
it('reads the domain_connect block with defaults', function (): void {
    $config = app(DnsConfig::class)->domainConnect;
    expect($config->providerId)->toBeNull()->and($config->keyHost)->toBe('_dcpubkeyv1')->and($config->httpTimeout)->toBe(5.0)->and($config->canSign())->toBeFalse();
});

it('restores newlines in a private key given with \n escapes', function (): void {
    config()->set('dns.domain_connect.private_key', "-----BEGIN PRIVATE KEY-----\\nabc\\n-----END PRIVATE KEY-----");
    expect(DomainConnectConfig::fromConfig()->privateKey)->toBe("-----BEGIN PRIVATE KEY-----\nabc\n-----END PRIVATE KEY-----");
});
```

- [ ] **Step 2: Run tests to verify they fail** — `vendor/bin/pest tests/Feature/ConfigTest.php`, expected FAIL.

- [ ] **Step 3: Implement `DomainConnectConfig`, extend `DnsConfig` and `config/dns.php`**

- [ ] **Step 4: Run tests to verify they pass** — expected PASS.

- [ ] **Step 5: Gate and commit**

```bash
composer qa
git add config src/Config tests/Feature/ConfigTest.php
git commit -m "feat(domain-connect): config block and typed DomainConnectConfig"
```

---

### Task 2: Bindings and facade

**Files:**
- Modify: `src/LaravelDnsServiceProvider.php` (register bindings), `composer.json` (`cboxdk/dns` constraint; facade alias `DomainConnect`)
- Create: `src/DomainConnect/RefusingSigner.php`, `src/Facades/DomainConnect.php`
- Test: `tests/Feature/DomainConnect/BindingsTest.php`, `tests/Feature/DomainConnect/FacadeTest.php`
- Fixtures: copy `tests/Fixtures/domain-connect/test-private.pem` and `test-ec.pem` (generate with `openssl ecparam -genkey -name prime256v1 -noout`) into `tests/Fixtures/domain-connect/`

**Interfaces:**
- Consumes (from `cboxdk/dns`): `Cbox\Dns\DomainConnect\{DomainConnect, Discoverer, SyncUrlBuilder, ZoneLocator}`, `Contracts\{Transport, Signer}`, `Transports\StreamTransport`, `Signers\OpenSslRs256Signer`.
- Produces:
  - `class RefusingSigner implements Signer { sign(): never /* throws RuntimeException: "Domain Connect signing needs DNS_DOMAIN_CONNECT_PRIVATE_KEY" */ }`
  - Singletons: `Transport` → `StreamTransport($config->httpTimeout)`; `Signer` → `OpenSslRs256Signer($config->privateKey)` when `canSign()`, else `RefusingSigner`; `ZoneLocator`, `Discoverer` (`allowNonPublicHosts: $config->allowNonPublicNameservers`), `SyncUrlBuilder($signer, $config->keyHost)`, `DomainConnect`.
  - `Cbox\LaravelDns\Facades\DomainConnect` with `@method` lines for `discover`, `applyUrl`, `recordSet`, `check`, `outcome`.
  - Provider-id guard: the service provider wraps `SyncUrlBuilder` construction so that building a URL whose template `providerId` differs from the configured `provider_id`, or with `provider_id` null, throws `RuntimeException` naming `DNS_DOMAIN_CONNECT_PROVIDER_ID`. Implement as a small decorator `ConfiguredSyncUrlBuilder extends SyncUrlBuilder` in `src/DomainConnect/`.

- [ ] **Step 1: Write the failing tests**

```php
it('binds a refusing signer when no key is configured', function (): void {
    expect(fn () => app(Signer::class)->sign('x'))->toThrow(RuntimeException::class, 'DNS_DOMAIN_CONNECT_PRIVATE_KEY');
});

it('binds the OpenSSL signer when a key is configured and refuses a non-RSA key', function (): void {
    config()->set('dns.domain_connect.private_key', file_get_contents(__DIR__.'/../../Fixtures/domain-connect/test-private.pem'));
    expect(app(Signer::class))->toBeInstanceOf(OpenSslRs256Signer::class);
    $this->app->forgetInstance(Signer::class);
    config()->set('dns.domain_connect.private_key', file_get_contents(__DIR__.'/../../Fixtures/domain-connect/test-ec.pem'));
    expect(fn () => app(Signer::class))->toThrow(RuntimeException::class, 'RSA');
});

it('refuses to build an apply url when provider_id is unset or does not match the template', function (): void {
    // provider_id null → RuntimeException containing DNS_DOMAIN_CONNECT_PROVIDER_ID; provider_id 'other.example' with a cbox.dk template → same
});

it('resolves the front door and the facade proxies it', function (): void {
    expect(DomainConnect::outcome(['error' => 'access_denied'])->succeeded())->toBeFalse();
});
```

- [ ] **Step 2: Run tests to verify they fail** — expected FAIL.

- [ ] **Step 3: Implement bindings, `RefusingSigner`, `ConfiguredSyncUrlBuilder`, facade, composer changes**

Run `composer update cboxdk/dns` after changing the constraint.

- [ ] **Step 4: Run tests to verify they pass** — expected PASS.

- [ ] **Step 5: Gate and commit**

```bash
composer qa
git add composer.json composer.lock src tests
git commit -m "feat(domain-connect): container bindings, refusing signer and DomainConnect facade"
```

---

### Task 3: Testing trait

**Files:**
- Modify: `src/Testing/InteractsWithDns.php` (add `fakeDomainConnect()`), `tests/TestCase.php` (nothing; the trait is already composed)
- Test: `tests/Feature/DomainConnect/InteractsWithDomainConnectTest.php`
- Fixture: `tests/Fixtures/domain-connect/cbox.dk.engage-sending.json` (copy of the `cboxdk/dns` fixture; `$template = Template::fromJson(file_get_contents(...))` in the tests below)

**Interfaces:**
- Produces: `InteractsWithDns::fakeDomainConnect(): FakeTransport` — binds `FakeTransport` as `Transport`, `FakeSigner` as `Signer`, rebuilds `Discoverer`/`SyncUrlBuilder`/`DomainConnect` over `fakeDns()`'s resolver (calling `fakeDns()` itself, so the two share one `FakeResolver`), and `allowNonPublicHosts: true`. Also `protected ?FakeSigner $fakeSigner` and `fakeSigner(): FakeSigner`.

- [ ] **Step 1: Write the failing tests**

```php
it('lets a host test stub a provider and assert the url it would redirect to', function (): void {
    $this->stubZone('acme.example', ['ns1.acme.example' => '192.0.2.1']);
    $this->fakeDns()->stubRecords('acme.example', RecordType::SOA, [new DnsRecord(RecordType::SOA, 'acme.example', 'ns1. host. 1 1 1 1 1')])
        ->stub('_domainconnect.acme.example', RecordType::TXT, ['dc.example'])->stub('dc.example', RecordType::A, ['203.0.113.1']);
    $this->fakeDomainConnect()
        ->stub('https://dc.example/v2/acme.example/settings', 200, ['providerId' => 'p', 'providerName' => 'P', 'urlSyncUX' => 'https://dc.example', 'urlAPI' => 'https://dc.example/api'])
        ->stub('https://dc.example/api/v2/domainTemplates/providers/cbox.dk/services/engage-sending', 200, '');
    config()->set('dns.domain_connect.provider_id', 'cbox.dk');

    $discovery = DomainConnect::discover('acme.example', $template);
    expect($discovery->supportsTemplate())->toBeTrue()
        ->and(DomainConnect::applyUrl(new ApplyRequest($template, $discovery->zone, ['mx' => 'm', 'dkim' => 'k']), $discovery->settings))->toEndWith('&sig=ZmFrZS1zaWc%3D&key=_dcpubkeyv1')
        ->and($this->fakeSigner()->signed())->toHaveCount(1);
});

it('shares one FakeResolver between fakeDns() and fakeDomainConnect() whichever is called first', function (): void { /* identity check via app(Resolver::class) */ });
```

- [ ] **Step 2: Run tests to verify they fail** — expected FAIL.

- [ ] **Step 3: Implement `fakeDomainConnect()` and `fakeSigner()`**

- [ ] **Step 4: Run tests to verify they pass** — expected PASS.

- [ ] **Step 5: Gate and commit**

```bash
composer qa
git add src/Testing tests
git commit -m "feat(domain-connect): fakeDomainConnect() for host application tests"
```

---

### Task 4: Commands

**Files:**
- Create: `src/Commands/DomainConnectDiscoverCommand.php`, `src/Commands/DomainConnectKeysCommand.php`, `src/Commands/DomainConnectUrlCommand.php`
- Modify: `src/LaravelDnsServiceProvider.php` (register the three)
- Test: `tests/Feature/Commands/DomainConnectDiscoverCommandTest.php`, `DomainConnectKeysCommandTest.php`, `DomainConnectUrlCommandTest.php`

**Interfaces:**
- Produces:
  - `dns:domain-connect:discover {name} {--template= : Path to a template JSON to check support for}` — two-column output: Zone, Host, Provider, Sync URL, API URL, Supported (`yes` / `no` / `unknown`); exit 0 when `isAvailable()`, 1 otherwise.
  - `dns:domain-connect:keys {--verify : Read the live TXT at <key_host>.<domain> and compare} {--domain= : The syncPubKeyDomain, required with --verify}` — prints one line per TXT string from `PublicKeyRecords::for()` of the public key derived from the configured private key (`openssl_pkey_get_details()['key']`); with `--verify`, reads TXT recursively, rebuilds with `toPem()`, prints MATCH / MISMATCH, exit 1 on mismatch or when no key is configured.
  - `dns:domain-connect:url {template : Path to template JSON} {name} {--var=* : name=value} {--group=*} {--redirect=} {--state=}` — runs discover then applyUrl, prints the URL; exit 1 with the exception message when the provider is unavailable or the request is invalid.

- [ ] **Step 1: Write the failing tests**

```php
it('prints discovery and exits 1 when the host does not speak domain connect', function (): void {
    $this->fakeDomainConnect(); /* zone stubs without _domainconnect */
    $this->artisan('dns:domain-connect:discover', ['name' => 'acme.example'])->expectsOutputToContain('Provider')->assertExitCode(1);
});

it('prints the TXT records for the configured key and verifies them in any order', function (): void {
    config()->set('dns.domain_connect.private_key', $pem);
    $this->artisan('dns:domain-connect:keys')->expectsOutputToContain('p=1,a=RS256,d=')->assertExitCode(0);
    $records = PublicKeyRecords::for($publicPem);
    $this->fakeDns()->stub('_dcpubkeyv1.cbox.dk', RecordType::TXT, array_reverse($records));
    $this->artisan('dns:domain-connect:keys', ['--verify' => true, '--domain' => 'cbox.dk'])->expectsOutputToContain('MATCH')->assertExitCode(0);
});

it('exits 1 from keys when no private key is configured', function (): void { });

it('builds a signed url from a template file and variables', function (): void {
    $this->artisan('dns:domain-connect:url', ['template' => $path, 'name' => 'acme.example', '--var' => ['mx=m', 'dkim=k']])->expectsOutputToContain('/services/engage-sending/apply?domain=acme.example')->assertExitCode(0);
});
```

- [ ] **Step 2: Run tests to verify they fail** — expected FAIL.

- [ ] **Step 3: Implement the three commands and register them**

- [ ] **Step 4: Run tests to verify they pass** — expected PASS (and `tests/ArchTest.php` still green).

- [ ] **Step 5: Gate and commit**

```bash
composer qa
git add src tests
git commit -m "feat(domain-connect): discover, keys and url Artisan commands"
```

---

### Task 5: Docs, changelog, CI matrix check

**Files:**
- Create: `docs/domain-connect/_index.md`, `docs/domain-connect/usage.md`
- Modify: `docs/index.md` (TOC entry), `docs/configuration/reference.md` (four keys), `docs/usage/commands.md` (three commands), `docs/testing/fake-resolver.md` or new `docs/testing/fake-domain-connect.md` (the trait), `README.md` (short section), `CHANGELOG.md` (`Unreleased` → `Added`), `.github/workflows/ci.yml` (confirm the matrix already covers 8.4/8.5 × 12/13; add nothing unless missing)

- [ ] **Step 1: Write the docs pages with frontmatter**

`usage.md` shows the app-side shape: discover on domain registration, store `Discovery::toArray()`, build `ApplyRequest`, redirect, parse the callback with `DomainConnect::outcome($request->query())`, re-check with `check()`. State that the callback route and state validation belong to the app.

- [ ] **Step 2: Update index, configuration reference, commands page, testing page, README, CHANGELOG**

- [ ] **Step 3: Verify links and frontmatter**

Run: `grep -L "^description:" docs/**/*.md docs/*.md` — Expected: no output.

- [ ] **Step 4: Gate and commit**

```bash
composer qa
git add docs README.md CHANGELOG.md
git commit -m "docs(domain-connect): usage, configuration, commands and testing"
```

Release is a separate step under the `cbox-release` skill.
