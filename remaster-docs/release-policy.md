# Proposed Release Policy

Status: proposal, 5 December 2026. This document defines release gates; it does
not declare the current repository compatible with modern PHP, ready for
production, or published on Packagist. The existing Composer manifest still
describes the upstream application skeleton. Package names below are provisional.

## 1. Purpose and compatibility promise

FuelPHP Framework Remaster should let existing FuelPHP applications adopt
supported PHP versions through documented, testable upgrades. It should also
allow new functionality to use maintained components and modern interfaces.
Compatibility means preserving documented behavior within an explicitly tested
scope. It does not mean retaining unsafe behavior or promising that every
application, extension, database driver, or template engine works unchanged.

Each release must state its tested PHP versions, package versions, extensions,
database coverage, known limitations, breaking changes, and migration steps.
Unsupported combinations must be distinguishable from combinations that have
failed testing. A broader Composer constraint alone is not evidence of support.

## 2. PHP and dependency baseline

The recommended minimum is **PHP 8.4**, with release testing on **8.4, 8.5 and
8.6**. PHP 8.6 was released on 19 November 2026. As of this policy date, PHP 8.2
approaches its security support deadline on 31 December 2026; PHP 8.4, 8.5 and
8.6 receive security support through 2028, 2029 and 2030 respectively. See the
[official PHP support table](https://www.php.net/supported-versions.php).

The matrix is a target until all required checks pass. Use current security
patches within each supported minor version. Record exact runtime and extension
versions with results. PHP 8.3 or earlier would require a separately justified
transition policy, not an implicit extension of this support promise.

Use Composer 2, declare runtime extensions explicitly, and choose maintained
dependency lines compatible with the baseline. PHPUnit 13 requires PHP 8.4 or
later according to its [support table](https://phpunit.de/supported-versions.html).
Modernizing the old test suite is a separate prerequisite. Compatibility scans
and automated refactoring assist that work; they do not replace runtime tests.

## 3. Package boundaries and installation

The proposed publishing model is:

| Provisional package | Role | Composer type |
| --- | --- | --- |
| `webdevhayes/fuel-remastered` | Starter application for new installations | `project` |
| `webdevhayes/fuel-core-remastered` | Reusable framework runtime for upgrades | `fuel-package` initially; a tested `library` layout migration later |

Neither proposed package is represented here as available. Packagist namespace
ownership and name availability must be verified before selecting final names.
Runtime publication also requires an actual runtime package; publishing the
starter alone does not deliver an upgradeable core.

A `library` installs into the consuming application's vendor directory. A
`fuel-package` uses custom installer behavior. If the transition preserves
`fuel/core`, its root application must explicitly map the renamed runtime to
that path and allow the trusted `composer/installers` plugin. A new package name
will not match an override written for `fuel/core`. Do not enable every plugin
with `allow-plugins: true`.

Document the bootstrap, vendor location, package paths and CLI entry point for
each supported installation layout. Test clean installation, updates and removal
in disposable applications. Installation must not overwrite application code
or configuration. Composer's `repositories`, `config` and scripts are root
concerns; a runtime dependency cannot impose those settings on its consumer.
See [Composer's schema](https://getcomposer.org/doc/04-schema.md),
[plugin permissions](https://getcomposer.org/doc/06-config.md#allow-plugins) and
the [Fuel installer mapping](https://github.com/composer/installers/blob/main/src/Composer/Installers/FuelInstaller.php).

## 4. Replacement claims and versioning

Use `replace` only for upstream code that the runtime actually supplies, and only
for the measured legacy version range. A blanket `fuel/core: *` would assert
unlimited compatibility and is unacceptable. Packages such as authentication,
ORM and email must not be marked replaced unless their compatible implementations
are included and tested. Use `conflict` where packages genuinely cannot coexist.

Do not assume `self.version` maps a remaster release to a different upstream
version series. Composer recommends it for aggregate packages whose component
versions match. The chosen replacement range needs solver fixtures for allowed
upgrades, excluded versions and duplicate runtime prevention.

The proposed first tag is **`v0.1.0-alpha.1`**, after a runnable baseline and
installation fixture exist. Later alpha and beta releases may change APIs, with
changes recorded. Release candidates freeze the intended stable contract.
**`v1.0.0`** requires every stable gate below. Subsequent releases follow
[Semantic Versioning](https://semver.org/); security related breaking changes
still need explicit migration guidance.

Omit a hard coded `version` field from package manifests; derive versions from
Git tags. Preserve published tags and release a new version for corrections.

## 5. Verification and stable release gates

Run verification locally or on existing self-hosted infrastructure. This policy
does not introduce GitHub-hosted workflows or associated billing. Once the
runtime and test tooling exist, each isolated PHP matrix environment should run:

```sh
composer validate --strict
composer install --no-interaction
composer check-platform-reqs
composer audit --locked
composer exec -- phpunit
```

These are proposed verification commands, not a claim that the current skeleton
already has a working test runner. `check-platform-reqs` checks the real runtime
and extensions even when `config.platform` is configured. See the
[Composer command reference](https://getcomposer.org/doc/03-cli.md).

Before a stable release, require:

- Passing tests on PHP 8.4, 8.5 and 8.6, with framework warnings and deprecations
  investigated rather than globally suppressed.
- Clean starter installation and legacy upgrade fixtures, including Composer
  install paths, class aliases, bootstrap order, CLI and package loading.
- Behavioral coverage for routing, requests, responses, sessions, cookies,
  validation, encoding, database operations, transactions and migrations.
- Database TLS tests covering successful verification, invalid certificates,
  hostname mismatch and refusal of an unencrypted fallback when TLS is required.
- Tests for applicable security boundaries, including CSRF, uploads, password
  verification, authorization hooks and production error handling.
- Isolated dependency resolution against both minimum supported and current
  allowed dependency versions; an application lock file must remain reproducible.
- A representative private migration rehearsal and a separate redistributable
  compatibility fixture, without publishing proprietary application material.
- Reviewed release notes, upgrade and rollback instructions, retained licensing,
  and an accurately scoped support statement.

Record commands, outcomes, exact commit and environment versions. A failed or
unavailable required check blocks the corresponding release claim.

## 6. Security, provenance and publication

`composer audit` reports known dependency findings. A clean result does not prove
the framework or its applications secure. Investigate relevant advisories,
application-level behavior and operational assumptions separately. Do not disable
dependency security policies merely to produce a green install. Any temporary
exception needs a documented reason, bounded scope, mitigation and review date;
an unresolved exploitable issue blocks a stable release.

Retain upstream MIT licensing, copyright notices and attribution. Track upstream
origins and significant modifications, and provide a security reporting policy
with a verified private reporting route before stable publication. Do not promise
response times or long-term maintenance that the maintainers cannot provide.

After the package is ready, verify namespace rights, validate release metadata,
inspect the distributed archive, tag the approved commit, submit the public
repository to Packagist and configure synchronization. Follow
[Packagist's publication instructions](https://packagist.org/about). No tag,
Packagist submission or stable release is authorized or performed by this
proposal itself.
