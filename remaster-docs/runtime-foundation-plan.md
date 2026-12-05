# FuelPHP Remastered Runtime Foundation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Status:** proposed implementation, not executed. All paths in Tasks 1–4 are in the existing `webdevhayes/fuel-core-remastered` fork unless stated otherwise. Runtime compatibility is not established by this document.

**Owner's chosen direction:** preserve existing applications and add modern features progressively. The detailed tasks remain a reviewable implementation proposal.

**Goal:** Produce an independently installable core runtime with a reproducible compatibility test harness for existing FuelPHP application bootstraps.

**Architecture:** Start from pinned upstream `fuel/core` code, preserve the first release's legacy aliases and `fuel/core/` installation layout, and prove them through a synthetic consuming application. Add test and package boundaries before changing the public runtime API. The existing `fuel-remastered` repository remains a starter project.

**Tech Stack:** PHP 8.4/8.5/8.6 target matrix; Composer 2; Composer Installers 2; PHPUnit 13.5; local or existing self-hosted execution.

**Spec:** [Framework remaster design](design.md).

## Global Constraints

- Proposed minimum: PHP 8.4. Test PHP 8.4, 8.5, and 8.6 separately.
- No supported-version claim until the corresponding runtime tests pass.
- Preserve global class aliases, application overload precedence, package bootstrap order, and the initial legacy installation layout.
- New public method types must not break existing application overrides.
- Keep MIT notices, upstream authorship, and exact baseline provenance.
- No private application source, credentials, logs, or identifying fixture data in the public repository.
- Resolve a compatible pinned companion package set before connecting the starter; retain its existing package roles rather than silently deleting dependencies to make installation pass.
- No stable release, Packagist submission, production deployment, or new hosted Actions workflow in this milestone.
- Provisional package names are not reserved or published. Verify Packagist ownership before final release metadata.

## Review Focus

- Application overrides registered before `Fuel::init()` must win over core aliases, including on a case-sensitive filesystem.
- A renamed package must install to the intended `fuel/core/` path in a real consumer, without relying on dependency-owned root configuration.
- Web and CLI requests must find the same application configuration and package classes when invoked from different working directories.
- An upgrade with an old runtime requirement must fail clearly or follow a tested replacement mapping; it must not leave two competing cores installed.
- Bootstrap failures must terminate with a nonzero CLI status and must not report a successful runtime check merely because an empty test passed.

---

## Task 1: Establish an independently installable runtime package

**Files:**

- Import: upstream `fuel/core` at `e866bd2fd36838bc879ae70f687ab6d25dd2955f`, including license/history.
- Modify: `composer.json`.
- Create: `docs/upstream-baseline.md`.
- Create: `tests/fixtures/legacy-app/composer.json` and `tests/fixtures/legacy-app/assert-layout.php`.
- Create: `docs/companion-package-matrix.md`, recording reviewed refs and installer constraints for every retained starter dependency.

**Interfaces:**

- Consumes: upstream core files; Composer's existing `fuel-package` installer contract.
- Produces: provisional package `webdevhayes/fuel-core-remastered`, installed by a root consumer at `fuel/core/`.
- The root fixture sets `vendor-dir: fuel/vendor`, permits only `composer/installers`, and maps the remaster package explicitly to `fuel/core/`.
- The fixture's `assert-layout.php` exits 0 only when core bootstrap, core autoloader, and the consumer Composer autoloader exist at the required paths; missing files produce a nonzero exit with their relative paths.
- A second full-starter solver fixture retains Auth, Email, Oil, ORM, Parser, and Upload. It pins reviewed compatible revisions and verifies that all dependencies resolve against Composer Installers 2. Use the existing ORM/Auth/Oil/Email/Parser development forks and upstream Upload 2.0.10 as initial candidates. Remove the optional `fuel/docs` development dependency deliberately and retain links to upstream documentation. Repository identities and reviewed source SHAs are recorded in the repository map; do not substitute moving upstream branches in release fixtures.

- [ ] **Step 1: Establish repository and provenance.** Create an isolated working branch in the existing runtime fork, verify the inspected upstream commit, preserve its license, and record the base SHA and any later upstream changes. Confirm no local/private application code is imported.
- [ ] **Step 2: Add the consuming fixture with a failing installation assertion.** Its path repository points to the runtime checkout, and its root package requires the proposed remaster. Assert `fuel/core/bootstrap.php`, `fuel/core/classes/autoloader.php`, and `fuel/vendor/autoload.php` are files after installation. Reject a second `fuel/packages/fuel-core-remastered/` runtime directory.
- [ ] **Step 3: Run the fixture before changing metadata.** Run `composer install --working-dir=tests/fixtures/legacy-app --no-scripts` and `php tests/fixtures/legacy-app/assert-layout.php`. Record the expected package-name/install failure.
- [ ] **Step 4: Update runtime metadata.** Rename the package, declare the tested PHP-minor range and actual required extensions, retain the initial installer type, and require the selected maintained dependency constraints. Do not claim a wildcard replacement. Add package source/support links only for verified repositories.
- [ ] **Step 5: Resolve the companion graph and repeat installation.** First record the current Installers 1 versus Installers 2 conflict, then select reviewed compatible companion revisions or patch their manifests in separately reviewable forks. Run both the minimal core fixture and full-starter solver fixture with clean temporary vendor/core directories and then in update mode. Verify intended package directories, one runtime, valid autoloader, and strict Composer validation. Run fixtures in isolated temporary copies so no tracked source directories are removed. Record behavioral gaps separately from successful resolution.
- [ ] **Step 6: Commit the coherent package boundary.** Include the upstream baseline record and installation assertion with the metadata change.

## Task 2: Build a real modern test bootstrap

**Files:**

- Modify: `composer.json`, `phpunit.xml`, `bootstrap_phpunit.php`, and existing test adapters only where needed.
- Create: `tests/bootstrap-remastered.php` and `tests/Compatibility/BootstrapTest.php`.
- Modify incrementally: meaningful existing tests such as `tests/arr.php`.

**Interfaces:**

- Consumes: Task 1's installed runtime/fixture layout.
- Produces: `composer test:compatibility`, running the synthetic compatibility suite with current PHPUnit and strict warning/deprecation handling.
- `tests/bootstrap-remastered.php` defines test application paths and initializes Fuel without production secrets, external services, or a real application database.
- Keep legacy test aliases separate from PHPUnit's own class naming to avoid duplicate-class conflicts.

- [ ] **Step 1: Add failing bootstrap assertions.** `BootstrapTest::testLegacyAliasesResolve()` checks `class_exists('Fuel')`, `class_exists('Arr')`, and equivalence of the legacy `Arr` behavior with `Fuel\Core\Arr`. `testMissingApplicationPathFails()` executes a subprocess with invalid paths and asserts a nonzero exit and no success marker.
- [ ] **Step 2: Run the new tests on PHP 8.4.** Confirm failure comes from the expected bootstrap/adapter incompatibility, not missing test discovery. Record the number of discovered and executed assertions.
- [ ] **Step 3: Modernize the test harness.** Require PHPUnit 13.5 in development, select the namespaced adapter intentionally, migrate obsolete XML settings, exception annotations, and provider declarations only as needed. Test helpers must not hide bootstrap failures.
- [ ] **Step 4: Migrate a meaningful existing behavior group.** Move the existing Arr tests to supported PHPUnit conventions and retain their assertions. Do not replace them with empty success tests. Keep unported historical tests visibly excluded with a reason instead of claiming the entire suite passed.
- [ ] **Step 5: Run the compatibility and ported suites on each target PHP minor.** Record warnings/deprecations separately and make new ones fail. Investigate runtime failures before changing expected assertions.
- [ ] **Step 6: Commit test infrastructure with its actual execution evidence.** Document remaining unported tests and do not describe a partial suite as full coverage.

## Task 3: Prove legacy application extension and request contracts

**Files:**

- Create: `tests/fixtures/legacy-app/fuel/app/bootstrap.php`.
- Create: fixture controllers, overload classes, routes, and a package bootstrap under that synthetic app.
- Create: `tests/Compatibility/ApplicationOverrideTest.php`, `RequestDispatchTest.php`, and `CliBootstrapTest.php`.
- Create: `tests/fixtures/legacy-app/public/index.php` and `tests/fixtures/legacy-app/bin/smoke.php`.
- Modify only for reproduced failures: core `bootstrap.php`, `classes/autoloader.php`, `classes/request.php`, or the relevant runtime class.

**Interfaces:**

- Consumes: Task 2 test bootstrap and Task 1 installation layout.
- Produces: a real request fixture whose ordinary route returns status 200 and body `remaster-ok`, whose not-found route returns 404, and whose CLI fixture prints `remaster-cli-ok` only after successful bootstrap and package loading.
- The fixture registers an application overload before initialization; its method returns `application-override`, while the unmodified core behavior remains accessible through its namespace.
- A synthetic package provides a class and a before/after event marker; expected order is fixed in its test.

- [ ] **Step 1: Write compatibility tests for the exact contracts.** Assert the override result, package loading order, ordinary status/body, 404 status, nested request restoration of the main request, and CLI nonzero failures. Include CLI runs from both the project root and an unrelated working directory.
- [ ] **Step 2: Execute tests against the pinned baseline.** Record actual failures. A passing baseline test is still a valuable characterization test; do not deliberately break correct behavior to manufacture a failure.
- [ ] **Step 3: Fix only reproduced runtime incompatibilities.** Preserve legacy signatures and alias precedence. Each fix must reference the failing fixture. Declare or adapt dynamic properties narrowly rather than suppressing all deprecations.
- [ ] **Step 4: Verify web behavior through a local HTTP process.** Use the fixture document root and loopback only; assert status, headers, and body over HTTP instead of relying solely on an in-process controller call. The process must be stopped even after test failure.
- [ ] **Step 5: Verify core bootstrap independently of Oil, then add a pinned Oil acceptance case.** Select a reviewed companion Oil revision, execute an actual harmless task, assert task output and exit status, and document any required companion changes. Do not call the direct CLI smoke script proof that Oil is supported.
- [ ] **Step 6: Run the matrix on a case-sensitive filesystem and commit.** Include evidence for the requested PHP minors and document any unresolved blocker without marking that version supported.

## Task 4: Make the release checks repeatable and connect the starter

**Files:**

- Create in runtime: `bin/verify`, `docs/testing.md`, and `docs/compatibility-status.md`.
- Modify in starter (`webdevhayes/fuel-remastered`): `composer.json`, `README.md`, and bootstrap/config templates only as required by the verified package boundary.
- Create in starter: `remaster-docs/upgrade-from-fuel-1.x.md`.

**Interfaces:**

- Consumes: Tasks 1–3 install/upgrade fixtures and compatibility tests.
- Produces: `bin/verify`, a fail-fast shell entry point that uses the selected PHP/Composer installation, runs strict metadata validation, dependency auditing, platform validation, and executable compatibility tests, and returns nonzero if any required gate fails.
- `docs/compatibility-status.md` records exact PHP, extension, Composer, dependency, upstream, and test revisions; statuses are `verified`, `blocked`, or `not run`.
- The starter's development branch may refer to a reviewed runtime development branch through an explicit root VCS repository during prerelease work. Public installation instructions remain labelled experimental until a release exists.

- [ ] **Step 1: Add a failing gate test.** Deliberately invoke the verification entry point with an invalid fixture or failing test and assert a nonzero process status; restore the fixture immediately. Ensure an empty test discovery cannot count as success.
- [ ] **Step 2: Implement `bin/verify`.** Run `composer validate --strict`, `composer audit --locked`, `composer check-platform-reqs`, then the compatibility tests. Check availability and versions of required executables; errors must state which prerequisite is missing. Run metadata-only checks without unsafe dependency scripts when appropriate.
- [ ] **Step 3: Run clean and lowest-dependency fixture resolutions.** Use `--prefer-lowest --prefer-stable` in a temporary consuming fixture; confirm the same behavior tests pass. Lock application fixtures, and record exact resolution evidence. Dependency conflicts remain blockers; do not bypass them with `--ignore-platform-reqs` or global insecure settings.
- [ ] **Step 4: Wire the starter to the verified runtime and companion branches.** Change its package identity, dependency set, and installation rules only once Task 1's actual package repositories exist and the full-starter solver fixture passes. Preserve user-owned application files; the upgrade guide must distinguish dependency changes from deliberate application bootstrap edits. Do not leave old companion constraints that force Composer Installers 1.
- [ ] **Step 5: Repeat fresh-install and upgrade acceptance from a temporary checkout.** Include a legacy core requirement conflict case and confirm the documented resolution. Run the HTTP and Oil cases again from the installed distribution.
- [ ] **Step 6: Record evidence and open reviewable pull requests.** Provide a concise current support table, remaining unported tests, unresolved security/integration work, and explicit absence of stable-release readiness. This milestone ends with runnable evidence, not a Packagist publication.

## Completion boundary

Milestone 1 is complete only when someone can reproduce a clean package install, representative legacy loading/dispatch, an actual Oil task, and failures of intentionally broken fixtures on the proposed PHP matrix. Database/TLS, session/authentication/encryption safety, companion-package coverage, and the private migration pilot remain required subsequent milestones before a stable release. No broad framework support claim should be inferred from these initial smoke tests.
