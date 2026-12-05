# Remastered starter development status

The starter and runtime packages declare
`~8.4.0 || ~8.5.0 || ~8.6.0`. Development acceptance has been exercised on Linux
with **PHP 8.4.28, 8.5.13 and 8.6.0**, using **Composer 2.11.3**, on 5 December
2026. Stable release acceptance remains tracked in
[core issue #13](https://github.com/webdevhayes/fuel-core-remastered/issues/13).

The original package-preparation baseline was
`f35497969f9ec348a87fcc2d1dc853a7c18d183d`. This batch continues the current
starter default branch at `0e10c6bd`, preserving its package identity and
Packagist development branch. Upstream MIT licensing and authorship are
retained. Historical upstream tags must not be presented as remastered stable
releases.

## Composer identities and installation

| Package | Development version | Installation path |
| --- | --- | --- |
| `webdevhayes/fuel-remastered` | `dev-1.8/master` | Application root |
| `webdevhayes/fuel-core-remastered` | `dev-1.9/develop` | `fuel/core/` |
| `webdevhayes/fuel-auth-remastered` | `dev-1.9/develop` | `fuel/packages/auth/` |
| `webdevhayes/fuel-email-remastered` | `dev-1.9/develop` | `fuel/packages/email/` |
| `webdevhayes/fuel-oil-remastered` | `dev-1.9/develop` | `fuel/packages/oil/` |
| `webdevhayes/fuel-orm-remastered` | `dev-1.9/develop` | `fuel/packages/orm/` |
| `webdevhayes/fuel-parser-remastered` | `dev-1.9/develop` | `fuel/packages/parser/` |

These packages are indexed on Packagist under the existing identities. The
starter uses explicit development requirements for the runtime packages and
retains `fuel/vendor/` for other dependencies. The forks conflict with the
original `fuel/*` packages; consumers must remove the old requirement when
adding its renamed counterpart. There is no wildcard replacement claim.

Use external Composer 2; the old Composer 1.6.4 PHAR is removed. Run
`php oil r install` after the first dependency resolution. The root manifest
retains its existing `post-install-cmd` hook only: Composer's first install
without a lock file uses update events, so that first resolution needs the
explicit task. Subsequent locked installs run the hook unless scripts are
disabled. Keep the application's generated lock file.

The install task preserves existing directory modes, including existing `0777`
permissions. Missing required directories are created with `0750` subject to
umask. Cache, log and temporary directories need read/write/traverse access;
configuration needs read/traverse access, allowing read-only production
configuration. Traverse checks apply on POSIX systems. Configuration-writing
generators or migrations need explicitly arranged write access at that stage.
Inaccessible directories, files at required directory paths and dangling
symlinks fail explicitly. Valid directory symlinks are supported without
changing target permissions. Access checks cover the CLI user; deployment must
provide the required access for its PHP worker user too. No recursive chmod or
ownership changes are performed.

## Executed starter acceptance

Each of the three PHP runtimes passed the same real starter flow:

- Composer dependency resolution without an existing lock file, followed by a
  locked install and the install hook.
- Explicit `php oil r install`, platform requirement checks, and verification
  that all six packages install at their expected legacy paths.
- Preservation of existing directory modes through Composer/Oil installation;
  read-only `0500` configuration is accepted unchanged, while unwritable `0500`
  cache storage is rejected unchanged with an actionable error and Oil exit 1.
- Execution of the starter's `robots` task through the installed Oil package.
- Normal Fuel application bootstrap through the actual `public/index.php`,
  served by a local PHP server with the installed Oil router.
- HTTP 200 with the starter welcome page and HTTP 404 with its missing-page
  view, without PHP warnings, deprecations or fatal errors in the checked output.

The validation used disposable applications with mirrored snapshots of the
starter, core and companion changes under review. Test-only Composer path
repositories selected those snapshots; those repository entries are not part
of the published starter manifest. This establishes the behavior of the tested
source, while applications select published revisions through their own
Composer resolution and lock file.

The [core runtime matrix](https://github.com/webdevhayes/fuel-core-remastered/blob/1.9/develop/docs/remaster-modern-runtime.md)
and [companion feature acceptance](https://github.com/webdevhayes/fuel-core-remastered/blob/1.9/develop/docs/companion-acceptance.md)
record broader database, cache, authentication, mail composition and local
transport, rendering, migration and concurrency checks. A successful starter
page alone does not establish those features.

## Remaining limits

The broader PHP 8.6 Memcached checks used **ext-memcached 3.4.1dev**, built from
the maintainers' upstream fix at
[`3c73b4f0abe5bbfbbbe686f44a8ae52fcd3e67ee`](https://github.com/php-memcached-dev/php-memcached/commit/3c73b4f0abe5bbfbbbe686f44a8ae52fcd3e67ee).
Released ext-memcached 3.4.0 did not compile against the tested PHP 8.6 runtime.
That backend remains an explicit deployment and release acceptance item; the
starter welcome-page checks do not exercise Memcached.

Application-specific authorization and migration, production web-server and
filesystem arrangements, deployment TLS and real mail providers, optional
Parser engines, Windows, and representative performance measurements need
their own acceptance checks. The starter retains development defaults until
the application configures its environment. Passing these checks does not
certify every legacy Fuel application, establish stable releases or demonstrate
a production speedup.

See [README.md](README.md) for installation and [TESTING.md](TESTING.md) for
verification entry points.
