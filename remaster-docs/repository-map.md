# Repository map and source baselines

Checked on 5 December 2026. These are source inventory results, not release or runtime test results. All listed source repositories were cloned locally for inspection. A local clone of an upstream repository is distinct from a fork in the project owner's GitHub account.

## Existing remaster repositories

| Repository | Inspected branch | Inspected commit | Current Composer name |
| --- | --- | --- | --- |
| [Starter](https://github.com/webdevhayes/fuel-remastered) | `1.8/master` | `f35497969f9ec348a87fcc2d1dc853a7c18d183d` | `fuel/fuel` |
| [Core](https://github.com/webdevhayes/fuel-core-remastered) | `1.9/develop` | `e866bd2fd36838bc879ae70f687ab6d25dd2955f` | `fuel/core` |
| [ORM](https://github.com/webdevhayes/fuel-orm-remastered) | `1.9/develop` | `022ab581a509681be147aa7e983bb1737271e5b4` | `fuel/orm` |
| [Auth](https://github.com/webdevhayes/fuel-auth-remastered) | `1.9/develop` | `ae4c92b591400959cb4fc5266ae0f055c763f317` | `fuel/auth` |
| [Oil](https://github.com/webdevhayes/fuel-oil-remastered) | `1.9/develop` | `3d877923014a3a842bf15ea761efa8781389aa20` | `fuel/oil` |

The four runtime/companion forks all use `composer/installers: ^2.3.0` at the inspected revisions. Their manifests still use upstream package names; the GitHub repository names alone do not establish separate Composer identities. The starter still selects the older 1.8 package set and Installers `~1.0`.

## Remaining packages

| Upstream source | Reviewed baseline | Decision for the first compatibility release |
| --- | --- | --- |
| [Email](https://github.com/fuel/email/tree/be84dc6963a07c79d9d099c2bdebd20c14954ebf) | `1.9/develop`, `be84dc6963a07c79d9d099c2bdebd20c14954ebf` | Prepare an owner fork named `fuel-email-remastered`; preserve the Email package API and install path. Owner fork creation is outstanding at this inventory date. |
| [Parser](https://github.com/fuel/parser/tree/679eaf0344d538ae30043d30374ad462da08ec59) | `1.9/develop`, `679eaf0344d538ae30043d30374ad462da08ec59` | Prepare an owner fork named `fuel-parser-remastered`; explicitly select/test supported template engines. Owner fork creation is outstanding at this inventory date. |
| [Upload](https://github.com/fuelphp/upload/tree/b8da14928c03dc36e85e292ceb33f703be2bb45f) | Stable `2.0.10`, `b8da14928c03dc36e85e292ceb33f703be2bb45f` | Test the upstream release as an upgrade from the starter's `2.0.6`. No fork needed until a concrete change requires one. |
| [Documentation](https://github.com/fuel/docs/tree/8e6f0c5bc2dba1e476042c30962c6c6442c68cfa) | `1.9/develop`, `8e6f0c5bc2dba1e476042c30962c6c6442c68cfa` | Keep as upstream reference; remove the optional Composer-installed docs dependency during the starter migration. No separate release-blocking fork. |

Email and Parser development manifests use Installers `^2.3.0`; their older stable releases retain Installers 1 constraints. Their development code also contains compatibility and behavior changes that require tests. Upload is a normal PSR-4 Composer library requiring `ext-fileinfo`, without a Fuel installer dependency.

## Installation paths that must be preserved initially

The proposed publishing names below still require Packagist namespace verification. After renaming, test these root-application path mappings rather than relying on the installer's package-name default:

| Proposed package | Initial consuming-application path |
| --- | --- |
| `webdevhayes/fuel-core-remastered` | `fuel/core/` |
| `webdevhayes/fuel-auth-remastered` | `fuel/packages/auth/` |
| `webdevhayes/fuel-orm-remastered` | `fuel/packages/orm/` |
| `webdevhayes/fuel-oil-remastered` | `fuel/packages/oil/` |
| `webdevhayes/fuel-email-remastered` | `fuel/packages/email/` |
| `webdevhayes/fuel-parser-remastered` | `fuel/packages/parser/` |

Do not add replacement claims until the package actually provides and tests the relevant legacy code. Auth's optional Ormauth mode requires ORM behavior even though the old manifest does not encode that relationship; test and document supported authentication modes. Parser backends and Opauth integrations remain optional and need their own compatibility decisions.

Monolog, phpseclib, Sodium compatibility, Markdown, Composer Installers, and optional template engines should normally remain upstream dependencies. Creating additional forks without a concrete maintenance requirement increases the remaster's maintenance burden.

See the [design](design.md), [runtime foundation plan](runtime-foundation-plan.md), and [release policy](release-policy.md) for how these source baselines become an installable and supported package set.
