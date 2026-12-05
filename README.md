# FuelPHP Remastered

A proposed modernization of FuelPHP for existing applications and supported PHP releases.

**Current status: design and compatibility assessment. No remastered runtime has been released, and this repository has not been verified on PHP 8.4, 8.5, or 8.6.**

## What this repository contains

This is a fork of the FuelPHP 1.8 application starter (`fuel/fuel`). Its existing
Composer manifest still installs the original FuelPHP core and companion packages.
The reusable framework implementation is maintained separately upstream in
[`fuel/core`](https://github.com/fuel/core) and related packages.

The planned remaster separates the starter from the runtime so that existing
applications can upgrade a Composer dependency while retaining a documented
compatibility path for their controllers, models, routes, and packages.

## Proposed direction

- Establish an installable runtime based on reviewed upstream compatibility work.
- Target PHP 8.4 as the minimum and test 8.4, 8.5, and 8.6 explicitly.
- Preserve useful FuelPHP extension contracts and document deliberate changes.
- Verify database TLS, sessions, authentication, encryption migration, and deployment behavior.
- Introduce modern services and maintained components through compatible adapters.
- Publish prereleases and then a stable Composer package only after the documented gates pass.

These are proposed goals, not current features or support guarantees.

## Design and implementation documents

- [Framework design, source findings, and migration strategy](remaster-docs/design.md)
- [First runtime milestone implementation plan](remaster-docs/runtime-foundation-plan.md)
- [Proposed release and Composer publication policy](remaster-docs/release-policy.md)
- [Repository map and reviewed source baselines](remaster-docs/repository-map.md)

Project documents live in `remaster-docs/` because the upstream starter reserves
the root `docs/` directory for the Composer-installed `fuel/docs` package.

The provisional package names are `webdevhayes/fuel-remastered` for the starter and
`webdevhayes/fuel-core-remastered` for the runtime. Neither name is represented
here as published or reserved. No Composer installation command is provided for
an unverified remaster release.

## Upstream and license

FuelPHP's upstream development core continues to receive compatibility work.
The remaster should preserve and review that work, with provenance and tests,
alongside its own changes.

The original [upstream README and contributor credits](remaster-docs/upstream-readme.md)
are retained for historical context. Its version and PHP compatibility statements
describe the upstream baseline, not this proposed remaster.

This project retains the [MIT license](LICENSE.md) and upstream attribution.
