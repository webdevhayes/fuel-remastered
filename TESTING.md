# Testing the remastered starter

Starter acceptance checks installation, normal application bootstrap, Oil
and HTTP dispatch. The core and companion packages have separate regression and
feature suites. Run the checks relevant to the application and PHP version you
will deploy; an install or welcome page cannot establish application coverage.

## Check a new starter application

Use PHP 8.4, 8.5 or 8.6 and external Composer 2. From the application root:

```sh
composer validate --strict
composer install
php oil r install
composer check-platform-reqs
composer audit --locked
php oil r robots REMASTER-CHECK
```

On a first install without `composer.lock`, dependency resolution uses Composer
update events and does not run this starter's `post-install-cmd` hook. Run the
install task explicitly as shown. Repeat `composer install` after the lock file
exists to check the normal locked-install hook. Preserve the lock file for
future verification and deployments.

The install task should report the four required application directories ready
and preserve their existing permissions. Cache, logs and temporary storage must
be readable, writable and traversable on POSIX; read-only configuration is
supported when readable and traversable. Missing directories use `0750` subject
to umask. Existing modes, including `0777`, stay unchanged. Run permission checks
as the actual deployment user; a privileged CLI process does not establish
access for a separate PHP worker account. See the
[installer permission guide](https://github.com/webdevhayes/fuel-core-remastered/blob/1.9/develop/docs/installer-permissions.md)
for permission regression coverage and configuration-writing deployment steps.

Start the local HTTP server in one terminal:

```sh
php -S 127.0.0.1:8000 -t public fuel/packages/oil/phpserver.php
```

In another terminal:

```sh
curl -i http://127.0.0.1:8000/
curl -i http://127.0.0.1:8000/missing-remaster-check
```

The first response should have HTTP 200 and the starter welcome page. The second
should have HTTP 404 and the starter's missing-page view. Check the CLI and
server output for PHP warnings, deprecations and exceptions. Stop the server
after verification.

The current acceptance run passed these installation, CLI and HTTP behaviors on
Linux with PHP 8.4.28, 8.5.13 and 8.6.0 and Composer 2.11.3. See
[REMASTER-STATUS.md](REMASTER-STATUS.md) for the source-snapshot method and scope.

## Run the framework regression suite

Use a separate checkout of
[`webdevhayes/fuel-core-remastered`](https://github.com/webdevhayes/fuel-core-remastered)
on its current `1.9/develop` branch. From that checkout:

```sh
composer install
composer test:remaster
```

This uses the core's dedicated `phpunit.remaster.xml` and PHPUnit 13.5; its
contributor dependencies require PHP 8.4.1 or later. Installing the starter does
not install a dependency's `require-dev` packages. The starter itself does not
ship an application PHPUnit configuration or claim that its legacy `oil test`
wrapper runs the current core suite.

The [core testing guide](https://github.com/webdevhayes/fuel-core-remastered/blob/1.9/develop/docs/remaster-testing.md)
lists required extensions, Node.js checks and disposable database/cache service
configuration. Missing optional service settings can produce skips; record them
and configure the required services before claiming that backend was verified.

From the same core checkout, the portable consumer verifier creates a fresh
synthetic application, installs local companion checkouts and checks normal
bootstrap, package paths, an application override, Oil and HTTP 200/404:

```sh
php tools/verify.php \
  --forks=/path/to/companion-checkouts \
  --composer=/path/to/composer.phar
```

The companion checkout directory must contain `fuel-auth-remastered`,
`fuel-email-remastered`, `fuel-oil-remastered`, `fuel-orm-remastered` and
`fuel-parser-remastered` on the intended development revisions. Use
`--php=/path/to/php` to select a child runtime explicitly. The separate
[companion verifier](https://github.com/webdevhayes/fuel-core-remastered/blob/1.9/develop/docs/companion-acceptance.md)
exercises ORM/Auth against a disposable database, local Email capture, real
Parser rendering and Oil generation/migrations.

## Application tests

Keep application tests in `fuel/app/tests` and configure an application-owned
PHPUnit dependency, bootstrap and XML configuration for the selected version.
Keep package tests with their package. Use the application bootstrap when the
behavior depends on real configuration, class overrides or package loading.
Tests should use disposable data and local capture services for side effects.

Existing Fuel test naming conventions and legacy PHPUnit configurations may
need migration to current PHPUnit APIs. Add regression coverage for your own
controllers, authentication and authorization, forms/CSRF, custom models, raw
SQL, mail transports and error pages. The framework's synthetic fixtures cannot
establish those application-specific behaviors.

Record the PHP and extension versions, dependency lock, configured services,
test/assertion counts, diagnostics and skips for each result. The PHP 8.6
Memcached development-extension caveat and broader stable release gates are
documented in [REMASTER-STATUS.md](REMASTER-STATUS.md).
