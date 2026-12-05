# FuelPHP Remastered: framework design and migration strategy

**Status:** design proposal based on a source audit, 5 December 2026. The project owner selected preserving existing applications and adding modern features progressively. The detailed implementation and package names below remain proposals; no release or PHP compatibility is certified, and names have not been published or reserved.

## Purpose

Give existing FuelPHP applications a maintained, Composer-managed upgrade path to supported PHP releases, then make modern application development possible without requiring an immediate rewrite of their controllers, models, routes, packages, or views.

The initial product is a dependable upgrade path. Its value depends on compatibility, security, tests, documentation, and release maintenance. Developer conveniences such as dependency injection, middleware, queues, scheduling, and storage integrations follow that foundation.

## 1. What exists today

The audit inspected this repository at [`f35497969f9ec348a87fcc2d1dc853a7c18d183d`](https://github.com/webdevhayes/fuel-remastered/tree/f35497969f9ec348a87fcc2d1dc853a7c18d183d), the current `1.8/master` baseline. It is a fork of `fuel/fuel`, the application skeleton. Its latest commit is dated 27 June 2019.

| Area | Verified baseline | Implication |
| --- | --- | --- |
| Composer identity | [`composer.json`](https://github.com/webdevhayes/fuel-remastered/blob/f35497969f9ec348a87fcc2d1dc853a7c18d183d/composer.json) says `fuel/fuel`, type `project` | The fork is not yet a distinct published runtime package. |
| PHP constraint | `>=5.4` | A permissive requirement does not establish modern PHP compatibility. |
| Runtime dependencies | Core, Auth, Email, Oil, ORM, Parser constrained to `1.8.*`; Upload to `2.0.6` | Runtime changes belong in those packages, which are not tracked here. |
| Installer | `composer/installers: ~1.0`; custom `fuel/core` installation path | Composer 2 and renamed package installation must be tested. |
| Bootstrap | `COREPATH`, `APPPATH`, `PKGPATH`, Fuel aliases, custom autoloader | These are compatibility contracts for applications. |
| Error/environment defaults | Public entry point enables displayed errors; app bootstrap falls back to development | New-project production defaults need deliberate hardening. |
| Test automation | [Travis configuration](https://github.com/webdevhayes/fuel-remastered/blob/f35497969f9ec348a87fcc2d1dc853a7c18d183d/.travis.yml) lists PHP 5.3/5.4/5.5/7.0 and downloads an installer over HTTP | No evidence here of a modern release matrix. |
| Test locations | Application test directories are placeholders; framework tests arrive with core | Test the runtime independently and through installable fixtures. |

### Upstream is still useful

The inspected upstream core development commit is [`e866bd2fd36838bc879ae70f687ab6d25dd2955f`](https://github.com/fuel/core/tree/e866bd2fd36838bc879ae70f687ab6d25dd2955f), dated 27 November 2026. It contains PHP 8.5/8.6 work, newer session handlers, phpseclib 3 support, Composer Installers 2 support, and support for newer Monolog releases. Its [manifest](https://github.com/fuel/core/blob/e866bd2fd36838bc879ae70f687ab6d25dd2955f/composer.json) still does not specify PHP, extension, or test-tool requirements.

The [comparison with upstream 1.9.0](https://github.com/fuel/core/compare/c91153842ca3a4ac04269cb5bdc0dd63d9ee98c7...e866bd2fd36838bc879ae70f687ab6d25dd2955f) contains substantial unreleased work. Start from an inspected, pinned development baseline, preserve its history and attribution, and establish test evidence before releasing it. Neither an old tag nor the latest development branch is automatically production-ready.

## 2. Approaches considered

| Approach | Benefit | Cost and limitation |
| --- | --- | --- |
| Patch the existing skeleton and relax version constraints | Small initial diff | Does not supply a remastered core, prove runtime compatibility, or fix application overrides. Insufficient for the stated goal. |
| Evolve the runtime with a compatibility boundary | Existing applications can move incrementally; upstream fixes remain reusable | Requires explicit legacy contracts, test fixtures, coordinated package releases, and maintenance discipline. **Recommended.** |
| Build a new framework API or rewrite applications in Laravel | Broad freedom to change architecture | Existing FuelPHP projects face substantial rewrites. It serves a different migration promise and should be an explicit separate decision. |

The owner selected the second approach: preserve existing applications and add modern features progressively. Preserve application behavior where safe, document intentional security changes, and add modern services through adapters. Do not promise a zero-change upgrade for all FuelPHP applications.

## 3. Package and repository boundaries

### Initial shape

Keep this repository as the starter project and remaster coordination point. The existing `webdevhayes/fuel-core-remastered` fork supplies the runtime source, and the owner has also provided ORM, Auth, and Oil forks. Email and Parser remaster forks have now been created under the same owner. Keeping package histories separate avoids introducing a monorepo split/publishing system before the first working release. The [repository map](repository-map.md) records the reviewed baselines and completed setup.

Provisional package names:

| Package | Responsibility | Initial type |
| --- | --- | --- |
| `webdevhayes/fuel-remastered` | New-application starter and documented setup | `project` |
| `webdevhayes/fuel-core-remastered` | Compatible core runtime | `fuel-package` for the first compatibility release |
| `webdevhayes/fuel-auth-remastered`, `webdevhayes/fuel-orm-remastered`, `webdevhayes/fuel-oil-remastered`, and corresponding Email/Parser packages | Companion runtime functionality | Explicitly tested package type and installation path |

Names are proposals. GitHub ownership does not establish Packagist namespace permission. Check ownership and final branding before publication. Keep MIT notices and upstream attribution in each derived package.

The first milestone must resolve the complete starter dependency graph. The current starter and inspected Auth/Oil 1.8 manifests require Composer Installers `~1.0`, while the inspected newer core requires `^2.3.0`; raising only the starter's direct constraint cannot resolve that conflict. The reviewed ORM/Auth/Oil development forks and Email/Parser development baselines already use Installers `^2.3.0`, so these are the coherent starting candidates. Select reviewed, pinned compatible revisions for every retained companion before changing the starter. Keep existing runtime package roles rather than silently dropping components to obtain a green install. Installability at this stage does not imply complete behavioral coverage of every companion.

Use upstream `fuelphp/upload` 2.0.10 as the initial upgrade candidate for the starter's older 2.0.6 dependency, subject to upload behavior and security tests; a separate Upload fork is not currently justified. Keep upstream documentation as a reference rather than a required runtime or development Composer package. Removing `fuel/docs` from dependency installation is a deliberate documentation-distribution decision, not removal of application functionality.

### Why retain the initial installation layout

An initial `fuel-package` runtime can keep existing `COREPATH` and application bootstrap paths working. The consuming root project must explicitly map the renamed core package to `fuel/core/`; the existing rule for `fuel/core` will not automatically match a different package name. Allow only the necessary Composer installer plugin.

For example, once the runtime package exists and has passed the install fixture, a consuming application's root configuration would include:

```json
{
  "config": {
    "vendor-dir": "fuel/vendor",
    "allow-plugins": {
      "composer/installers": true
    }
  },
  "extra": {
    "installer-paths": {
      "fuel/core/": ["webdevhayes/fuel-core-remastered"]
    }
  }
}
```

This is an illustrative fragment, not a complete install command or a claim that the package exists. Each companion package needs its own path check. Composer's root-only configuration cannot be imposed by a dependency.

A standard `library` under `vendor/` is a sensible later destination. Introduce it through a separately tested bootstrap migration rather than changing filesystem layout, class loading, dependencies, and application APIs in the same release.

### Replacement semantics

Do not publish the remaster as `fuel/core`, and do not use a wildcard `replace` to make dependency resolution succeed. A package may replace only code it actually contains and legacy version ranges its fixtures validate. If remaster version `1.0.0` represents compatibility with Fuel `1.8` or `1.9`, `self.version` alone does not express that mapping.

Before validating a replacement range, consumers can explicitly remove the old runtime requirement and select the remastered one on a migration branch. Composer must refuse simultaneous incompatible runtime installations. Decide the final `replace`/`conflict` mapping using dependency-resolution tests, including transitive requirements, rather than metadata guesswork.

## 4. PHP and dependency policy

**Proposed minimum: PHP 8.4. Test PHP 8.4, 8.5, and 8.6 separately.** The official support table lists security support through December 2028, 2029, and 2030 respectively. PHP 8.6 was released on 19 November 2026. PHP 8.2 reaches end of security support on 31 December 2026, so it is a poor foundation for a new long-lived remaster.

Do not advertise a minor version until installation, bootstrap, unit, integration, and migration tests pass on that version. A short-lived PHP 8.3 transition line should exist only if a concrete migration need justifies maintaining it. Historical PHP can be used in an isolated baseline environment; it is not a deployment target for the new release.

Declare extensions from actual runtime requirements. Separate optional image, database, and storage integrations so that the core does not unnecessarily require every extension. Validate CLI and web extension parity in the deployment guide.

Keep modern runtime dependencies on maintained release lines selected through compatibility tests. Move directly pinned old transitive dependencies out of application manifests where they are no longer needed, but inspect application calls before doing so. Logging, crypto, mail, HTTP, and test-tool major upgrades are behavioral changes, not simple constraint edits.

## 5. The compatibility contract

The first release should explicitly cover:

- Global class aliases, underscore/lowercase class discovery, application overload precedence, and package bootstrap order.
- `Controller`, `Controller_Hybrid`, request routing, HMVC subrequests, response status/headers/body, error routes, and views.
- `Model_Crud`, query builder, database result behavior, and optional ORM models and relationships.
- Config environment merging, `Fuel::init()`, package/module loading, and filesystem constants.
- Oil task discovery, command exit codes, migrations, and test bootstrap integration.
- Session read/write/rotation, cookies, CSRF behavior, existing password formats, and existing encrypted data.

New PSR-4 code can coexist with legacy mappings. Avoid a wholesale filename/namespace rewrite or new parameter/return types on widely extended legacy methods before subclass fixtures prove compatibility. Do not hide PHP compatibility problems through blanket deprecation suppression or blanket dynamic-property allowances. Declare application-owned properties or provide narrow, justified compatibility shims.

Public fixtures must be synthetic. Private applications provide acceptance evidence without becoming public test source or public security reports.

## 6. Correctness and security work before a stable release

### Database and verified TLS

Upstream's inspected [MySQLi connection](https://github.com/fuel/core/blob/e866bd2fd36838bc879ae70f687ab6d25dd2955f/classes/database/mysqli/connection.php) does not configure `ssl_set()` or certificate verification and still calls `mysqli::ping()`, deprecated from PHP 8.4. Its connection wrapper also needs modern exception normalization. The [PDO connection](https://github.com/fuel/core/blob/e866bd2fd36838bc879ae70f687ab6d25dd2955f/classes/database/pdo/connection.php) passes top-level `attrs` into PDO, so TLS is already possible through that path; it would be inaccurate to say FuelPHP cannot use TLS at all.

Provide a documented connection policy for both drivers: required TLS when configured, CA trust, hostname verification, optional client certificates, timeout controls, and redacted diagnostics. A requested verified connection must never silently fall back to plaintext. Cover PHP 8.5's newer PDO MySQL constants without emitting deprecations on supported minors.

Run integration cases against isolated database services with valid and invalid certificates. Assert failure for an untrusted CA, wrong hostname, and an unencrypted server when TLS is required. Test charset, result conversion, migrations, savepoints, transactions, and persistent connection behavior. Inspect automatic reconnect/retry logic: non-idempotent writes and active transactions must not be replayed blindly after a connection failure.

### Authentication, encryption, sessions, and request security

Introduce a password-hasher adapter using PHP's password API. Preserve explicitly supported legacy verification and upgrade hashes after successful authentication. Password storage size, linked account records, reset flows, and rollback-compatible readers must be addressed together. New password-reset tokens need secure randomness, hashed storage, expiration, and single-use enforcement.

Version encrypted payloads. Keep the necessary legacy readers until data is migrated; replacing keys or crypto libraries without a format migration can make stored data unreadable. New encryption should use maintained authenticated encryption with explicit key rotation.

Test native and framework session drivers on every supported PHP minor, including strict-mode behavior, session ID rotation on login/privilege changes, destruction, expiry, and return types. Upstream's version-specific handlers require runtime validation; their existence alone is not evidence of correctness.

Harden new-project cookie, CSRF, trusted-proxy, CORS, upload, and error-display defaults. Supply migration guidance for applications with embedded/cross-origin flows. Security changes that invalidate unsafe legacy behavior must be explicit and testable. CSP and other response headers need configurable policy rather than one global value that breaks integrations.

### Dependency and copied-library inventory

Use Composer audit for Composer-managed dependencies and a separate inventory for copied PHP libraries, frontend assets, and external binaries. Do not equate zero advisory results with an absence of vulnerabilities. Remove abandoned integrations only after finding their callers or documenting a replacement.

## 7. Modern developer experience

Use maintained implementations at clear interfaces. Symfony provides independently usable components; a remaster does not need to recreate its own mailer, console parser, HTTP client, or locking primitives merely to expose familiar application APIs.

| Capability | First useful delivery | Compatibility approach |
| --- | --- | --- |
| Dependency injection | Container and constructor injection for new services | PSR-11 interoperability; retain legacy factories/facades as adapters. |
| HTTP middleware | Ordered request/response middleware with outer error handling | PSR-7/17/15 bridge; explicitly reconcile mutable Fuel responses and immutable messages. |
| HTTP clients | Maintained client with timeouts and consistent failures | PSR-18 interface and legacy request adapter. |
| Logging | Structured context, request correlation, redaction | PSR-3 with compatible Fuel logging entry points. |
| Mail and notifications | Maintained transport and test fake | Preserve legacy send call sites through adapters; queue integration later. |
| Storage and cache | Local/object storage adapters, consistent cache contracts | Add services without forcing application filesystem rewrites. |
| Queues | Durable dispatch, retries, idempotency, failures, worker lifecycle | Separate worker bootstrap; compatibility tests for application tasks. |
| Scheduling | Explicit command schedule, overlap protection, locks | Keep ordinary Oil commands usable. |
| Routing/validation | Optional typed route parameters, binding, API response helpers | Preserve existing routes; add new APIs deliberately. |
| Tooling | Generators, environment checks, migration diagnostics, health checks | Commands usable locally and on existing self-hosted infrastructure. |

Do not promise persistent workers, coroutine safety, or Octane-equivalent behavior until global request state and reset boundaries are audited. A conventional PHP-FPM runtime remains the initial execution model.

## 8. Verification model

Upstream has real tests and many placeholder files. The inspected MySQLi test contains only an empty `test_foo()`. Existing array and other tests are useful but retain old PHPUnit conventions. Modernize them instead of discarding the suite or counting files as coverage.

Use a currently supported PHPUnit line appropriate for PHP 8.4; the official table currently lists PHPUnit 13.5 as requiring PHP 8.4. Adopt PHPStan incrementally with a reviewed legacy baseline and require clean new code. Use Rector for reviewed transformations and PHPCompatibility as supporting analysis. Static scans do not replace executing the application.

Release evidence must cover:

1. Fresh starter installation, existing-application update, lowest permitted dependencies, and current dependencies.
2. Case-sensitive Linux class loading and the supported developer environment.
3. CLI bootstrap, ordinary web requests, HMVC requests, database writes and transactions, and session persistence.
4. Bad certificates, lost database connections, expired/tampered credentials, malformed requests, and failure cleanup.
5. Representative private application workflows using synthetic or approved test data.
6. Rollback rehearsal, including database/data formats that an older application may not understand.

Use reproducible local/container commands or existing self-hosted infrastructure. No new hosted GitHub Actions usage is needed for this proposal. Pin runtime image digests when constructing the matrix, record exact package locks, and collect commands and outputs in the release record. A placeholder test or suppressed warning must not produce a false supported-version badge.

## 9. Delivery milestones

| Milestone | Deliverable | Acceptance gate |
| --- | --- | --- |
| 0: audited design | Baseline, architecture proposal, release policy, first implementation plan | Clear package boundaries and no unsupported claims. This is the current documentation work. |
| 1: runnable runtime | Core package based on pinned upstream, a solvable pinned companion package set, modern test bootstrap, synthetic install/upgrade fixtures | Fresh install and legacy route/CLI/overload smoke tests pass on the proposed PHP matrix. |
| 2: critical behavior | Verified DB TLS, exception/retry semantics, sessions, password/crypto migration contracts | Integration and negative tests pass; companion packages selected and tested together. |
| 3: migration pilot | Private reference application on modern PHP with application-specific fixes | Real workflows, deployment paths, and rollback rehearsal pass in isolated staging. |
| 4: beta developer experience | Selected container/middleware/mail/storage/queue conveniences and migration tooling | Stable documented interfaces and upgrade fixtures; no unrelated API churn. |
| 5: stable Composer release | Published packages, starter, upgrade guide, changelog, support/security policy | All advertised support is backed by repeatable release evidence. |

Use prereleases to gather feedback after a runnable baseline exists. A `1.0.0` tag is the remaster's own compatibility promise, not a claim to be FuelPHP 1.0 or Laravel-equivalent. See [release policy](release-policy.md) for the complete gate.

## 10. Immediate implementation scope

The [first implementation plan](runtime-foundation-plan.md) covers milestone 1 only. It creates a separately installable core, establishes meaningful tests, and proves the legacy loading/request/CLI boundary. Database, security behavior, and application migration have separate acceptance scopes rather than being hidden inside one enormous dependency-update pull request.

Final package branding, updated package metadata, and a test host with PHP/Composer are prerequisites for publishing. The required runtime repositories are now available. The recommendation can be implemented on isolated branches without altering a production application. Stable tags, Packagist publication, and deployment are later actions after reviewable test evidence exists.

## Audit limits

This assessment used repository source, manifests, lockfile evidence where available, and current primary documentation. The analysis environment had no PHP, Composer, or Docker executable, so no PHP runtime matrix, dependency resolution, Composer audit, database integration, or application acceptance tests were run. No compatibility or security certification is implied. Private application findings are deliberately excluded from this public document.

## Primary references

- [PHP supported versions](https://www.php.net/supported-versions.php) and [PHP 8.6 release](https://www.php.net/releases/8.6/en.php).
- [Composer schema: package types, root-only fields, replace/conflict](https://getcomposer.org/doc/04-schema.md).
- [Composer plugin permissions](https://getcomposer.org/doc/06-config.md#allow-plugins) and [Fuel installer paths](https://github.com/composer/installers/blob/main/src/Composer/Installers/FuelInstaller.php).
- [Packagist publication and naming](https://packagist.org/about).
- [PHPUnit supported releases](https://phpunit.de/supported-versions.html).
- [Accepted PHP-FIG interfaces](https://www.php-fig.org/psr/).
- [Symfony components](https://symfony.com/packages) and [release support](https://symfony.com/releases).
- [PHP 8.4 deprecations](https://www.php.net/manual/en/migration84.deprecated.php), [PHP 8.5 deprecations](https://www.php.net/manual/en/migration85.deprecated.php), and [PHP 8.6 deprecations](https://www.php.net/manual/en/migration86.deprecated.php).

External support/version facts were checked on 5 December 2026 and must be rechecked at release time.
