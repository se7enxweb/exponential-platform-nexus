# Exponential Platform Nexus 6

[![PHP](https://img.shields.io/badge/PHP-8.4%20to%208.7-8892BF?logo=php&logoColor=white)](https://php.net)
[![Symfony](https://img.shields.io/badge/Symfony-8%20(7x%20Synergy%208)-000000?logo=symfony&logoColor=white)](https://github.com/se7enxweb/synergy)
[![Platform](https://img.shields.io/badge/Platform-DXP%20v3.0%20(Ibexa%206)-orange)](https://github.com/se7enxweb/exponential-platform-dxp)
[![License: GPL v2 (or any later version)](https://img.shields.io/badge/License-GPL%20v2%20(or%20any%20later%20version)-blue.svg)](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html)

**Exponential Platform Nexus 6** is the media site skeleton of Exponential Platform: a complete website with a
content model, demo content and page layouts built with **Exponential Platform Layouts**, running two content kernels in one
Symfony application on one database:

- **Exponential Platform DXP v3.0**, the Ibexa 6 based platform: content repository, Admin UI, REST API v2,
  GraphQL and the Twig front end, with the Site API, Tags, Content Browser, information collection and the other
  site tools of the media site.
- **The Exponential 6 kernel** (the legacy kernel) with its admin interface and siteaccesses, booted inside Symfony
  by **Legacy Bridge 6.x**.

Content written by either kernel is read by the other. **7x Synergy 8** provides Symfony 8. Supported PHP versions
are **8.4 to 8.7**.

The 6.x branch is the Nexus 6 line; its releases are tagged `v6.0.0.x`. Nexus 6 is the release number of this skeleton; Exponential Platform Layouts keeps its own numbering (2.0).

---

## Contents

1. [Release lines](#release-lines)
2. [What is in the box](#what-is-in-the-box)
3. [Requirements](#requirements)
4. [Installing](#installing)
5. [Siteaccesses and access points](#siteaccesses-and-access-points)
6. [One database for both kernels: the language bitmask](#one-database-for-both-kernels-the-language-bitmask)
7. [Packages of the 6.x line](#packages-of-the-6x-line)
8. [Documentation and help](#documentation-and-help)
9. [Contributing](#contributing)
10. [Credits, copyright and license](#credits-copyright-and-license)

---

## Release lines

| Line | Branch | Platform | Symfony | PHP | Legacy kernel | Current version |
|---|---|---|---|---|---|---|
| Nexus 6 | `6.x` | DXP v3.0 (Ibexa 6) | 8 (7x Synergy 8) | 8.4 to 8.7 | yes | `v6.0.0.x` |
| 1.3.0.x | `1.3.0.x` | Platform v5 (Ibexa 5) | 7.4 | 8.4 to 8.6 | yes (since 1.3.0.12) | [1.3.0.13](https://github.com/se7enxweb/exponential-platform-nexus/releases/tag/1.3.0.13) |
| 1.2.0.x | `1.2.0.x` | Ibexa OSS 4.6 | 5.4 | 8.2 or newer | yes | [v1.2.0.5](https://github.com/se7enxweb/exponential-platform-nexus/releases/tag/v1.2.0.5) |
| 1.1.0.x | `1.1.0.x` | Platform 3.3 | 5.4 | 8.0 or newer | yes | [v1.1.0.14](https://github.com/se7enxweb/exponential-platform-nexus/releases/tag/v1.1.0.14) |
| 2.5 generation | `master`, `1.0.0.x` | Platform 2.5 | 3.4 | 8.1 or newer | yes | [v2.5.0.9](https://github.com/se7enxweb/exponential-platform-nexus/releases/tag/v2.5.0.9), [1.0.0.11](https://github.com/se7enxweb/exponential-platform-nexus/releases/tag/1.0.0.11) |

Moving a site from one line to the next is described in
[chapter 11 of the book](doc/book/11-upgrading-between-lines.md).

---

## What is in the box

| Component | 6.x line |
|---|---|
| Platform | Exponential Platform DXP v3.0 (`se7enxweb/exponential-platform-dxp` 6.0), Ibexa 6 based |
| Platform kernel | `se7enxweb/exponential-platform-dxp-core` 6.x (replaces `ibexa/core`) |
| Symfony | 8, provided by [7x Synergy 8](https://github.com/se7enxweb/synergy) (`se7enxweb/synergy`) |
| Legacy kernel | Exponential 6 (`se7enxweb/exponential`) in `ezpublish_legacy/`, through Legacy Bridge 6.x and the database translator |
| Page builder | Exponential Platform Layouts 2.0 with its Ibexa 6 integration, the Site API integration and the relation list and Tags queries |
| Site tools | Site bundle 6.x, Site API, Tags, search extra, enhanced link, information collection, admin UI extra, toolbar, scheduled visibility, site installer, migration bundle |
| Demo sites | Fit & Healthy (`fh_eng`, default) and Bold Agency (`bold_eng`, `bold_ger`) |
| Databases | MariaDB / MySQL, PostgreSQL, SQLite |
| Front end build | Webpack Encore, Yarn 1.x, Node.js 24 |
| PHP | 8.4 to 8.7 |

---

## Requirements

- **PHP 8.4 to 8.7** with `ctype`, `curl`, `gd`, `iconv`, `intl`, `json`, `mbstring`, `xml`, `xsl`, `zip`, `sockets` and the
  PDO driver of your database (`pdo_mysql`, `pdo_pgsql`, or `pdo_sqlite` and `sqlite3`); `memory_limit = 2G` for the
  command line ([why and where](doc/sevenx/INSTALL.md#memory-for-composer-and-the-console)).
- **Composer 2**.
- **Node.js 24** and **Yarn 1.22** (through corepack).
- A database: **MariaDB 10.6+ / MySQL 8.0+**, **PostgreSQL 14+**, or **SQLite 3.35+**.
- A web server: Apache 2.4 or nginx with PHP-FPM, Exponential Velocity, or the Symfony CLI for development.

---

## Installing

```bash
# 1. Get the 6.x branch
git clone -b 6.x https://github.com/se7enxweb/exponential-platform-nexus.git nexus
cd nexus

# 2. Configure the environment
cp .env .env.local
# Set APP_SECRET and DATABASE_URL, for example:
#   MariaDB:    DATABASE_URL="mysql://user:password@127.0.0.1:3306/nexus?serverVersion=10.11.0-MariaDB&charset=utf8mb4"
#   PostgreSQL: DATABASE_URL="postgresql://user:password@127.0.0.1:5432/nexus?serverVersion=16&charset=utf8"
#   SQLite:     DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_dev.db"

# 3. PHP packages, in the tested versions of composer.lock
composer install --no-scripts

# 4. The links to the Exponential kernel first: the demo stores its pictures and files through them.
#    Then the database: both kernels' tables, Exponential Platform Layouts and the media site demo content
php bin/install-legacy-links
php bin/console ezpublish:legacy:assets_install --symlink --relative --force public
php bin/console exponential:install exponential-media --no-interaction

# 5. Bundle assets, legacy extensions and autoloads
php bin/console assets:install --symlink --relative public
php bin/console ezpublish:legacybundles:install_extensions --relative
php bin/console ngsite:symlink:project
php bin/console ezpublish:legacy:script bin/php/ezpgenerateautoloads.php
php bin/console cache:clear

# 6. Front end and Admin UI assets (Node.js 24)
corepack enable
yarn install
composer run-script ibexa-assets
# development (APP_ENV=dev, the value in .env) reads public/assets/app/build_dev, production public/assets/app/build
yarn build:dev        # with APP_ENV=prod: yarn build:prod

# 7. Start
symfony server:start
```

The CI of this branch runs these steps on every push, on PHP 8.4, 8.5 and 8.6 with MariaDB, PostgreSQL and SQLite,
and checks the front end with its Exponential Platform Layouts blocks, the Admin UI sign-in, both legacy siteaccesses, and
content written by one kernel and read by the other ([dual-kernel.yml](.github/workflows/dual-kernel.yml)). It keeps
the `composer.lock` it resolved as an artifact.

The full installation and operations guide is [doc/sevenx/INSTALL.md](doc/sevenx/INSTALL.md).

---

## Siteaccesses and access points

| URL | What it is |
|---|---|
| `/` | Fit & Healthy demo site (`fh_eng`, the default siteaccess); `/bold_eng/` and `/bold_ger/` for Bold Agency |
| `/adminui/login` | Platform Admin UI sign-in |
| `/nglayouts/admin` | Exponential Platform Layouts admin |
| `/nglayouts/app` | Exponential Platform Layouts editor |
| `/legacy_site/` | Exponential 6 front end (`legacy_site`) |
| `/legacy_admin/user/login` | Exponential 6 admin interface sign-in (`legacy_admin`) |
| `/api/ibexa/v2/` | REST API v2 (session authentication; JWT firewalls ship commented out) |
| `/graphql` | GraphQL |

The demo installation signs in with `admin` / `publish`. Change the password right after the first sign-in.

---

## One database for both kernels: the language bitmask

**How many content languages?** Core 6.0.0.9 and later have no fixed maximum number of content languages. 62 of them can
be the main language of content, because each of these is one bit of the mask; further ones are for translations. Core
4.6.33.10 and later, and core 5.1.7 and later in Exponential Platform Legacy 5, can do this too. Older versions and all
other lines have at most 62 content languages. The further ones are switched on in the development version of
Exponential (main branch), and only when every platform on this database has one of the versions named here. Do not
switch them on yet for a public site on Oracle, SQL Server or MongoDB. The guide of the core: [More than 62 content
languages](https://github.com/se7enxweb/core/blob/6.x/doc/content-languages.md).

Upstream Ibexa 6.0 removed the language bitmask from the content tables (`language_mask` and the
always-available bit in `language_id`). The Exponential 6 kernel reads and writes content through that bitmask.
The se7enxweb 6.x platform kernel keeps it, so both kernels go on sharing one database without a conversion, and
Tags keeps storing its translations the same way.

---

## Packages of the 6.x line

All on Packagist:

| Area | Packages (branch) |
|---|---|
| Platform | `se7enxweb/exponential-platform-dxp` 6.0, `se7enxweb/exponential-platform-dxp-core`, `se7enxweb/rest`, `se7enxweb/admin-ui` and the other `se7enxweb` 6.x platform packages (`6.x`) |
| Symfony | `se7enxweb/synergy` 8 |
| Legacy | `se7enxweb/exponential`, `se7enxweb/legacy-bridge`, `se7enxweb/ezplatform-xmltext-fieldtype` (`6.x`), `se7enxweb/sevenx_exponential_platform_v5_database_translator` |
| Exponential Platform Layouts | `se7enxweb/layouts-core`; `se7enxweb/layouts-ibexa`, `se7enxweb/layouts-ibexa-site-api`, `se7enxweb/layouts-ibexa-relation-list-query`, `se7enxweb/layouts-ibexa-tags-query`, `se7enxweb/content-browser-ibexa` (`ibexa6`); `netgen/layouts-standard`, `netgen/layouts-ui`, `netgen/content-browser` 2.0 |
| Site tools | `se7enxweb/site-bundle` (`6.x`); `se7enxweb/ibexa-site-api`, `se7enxweb/tagsbundle`, `se7enxweb/ibexa-search-extra`, `se7enxweb/ibexa-fieldtype-enhanced-link`, `se7enxweb/information-collection-bundle`, `se7enxweb/ibexa-admin-ui-extra`, `se7enxweb/toolbar`, `se7enxweb/ibexa-scheduled-visibility`, `se7enxweb/site-installer-bundle`, `se7enxweb/ibexa-migration-bundle2`, `se7enxweb/enhanced-selection-bundle`, `se7enxweb/ibexa-forms-bundle`, `se7enxweb/content-type-list-bundle`, `se7enxweb/birthday-bundle`, `se7enxweb/open-graph-bundle`, `se7enxweb/siteaccess-routes-bundle`, `se7enxweb/ez-core-extra-bundle` (`ibexa6`) |

Packages that keep their own version numbers carry their Ibexa 6 work on an `ibexa6` branch; the others use `6.x`.

---

## Documentation and help

| Resource | Where |
|---|---|
| Installation and operations guide | [doc/sevenx/INSTALL.md](doc/sevenx/INSTALL.md) |
| The short guide and the book (all release lines) | [doc/INSTALL.md](doc/INSTALL.md), [doc/book/README.md](doc/book/README.md) |
| Documentation hub | [doc.exponential.earth](https://doc.exponential.earth) |
| Exponential Platform Legacy 6 (the same 6.x stack as a starter skeleton) | [exponential-platform-legacy, branch 6.x](https://github.com/se7enxweb/exponential-platform-legacy/tree/6.x) |
| The Exponential 6 kernel | [github.com/se7enxweb/exponential](https://github.com/se7enxweb/exponential) |
| Platform website | [platform.exponential.earth](https://platform.exponential.earth) |
| 7x | [se7enx.com](https://se7enx.com) |
| Issues | [github.com/se7enxweb/exponential-platform-nexus/issues](https://github.com/se7enxweb/exponential-platform-nexus/issues) |
| Security reports | privately to [security@se7enx.com](mailto:security@se7enx.com) |
| Support subscriptions | [support.exponential.earth](https://support.exponential.earth) |

---

## Contributing

1. Fork [the repository](https://github.com/se7enxweb/exponential-platform-nexus) and branch from `6.x`.
2. Install as above and make your change.
3. Open a pull request against `6.x`. The dual kernel CI runs on it.

A change to one of the ported packages goes to that package's repository first (on its `6.x` or `ibexa6` branch).

---

## Credits, copyright and license

Exponential Platform Nexus is maintained by [7x](https://se7enx.com) and the Exponential community. It builds on:

- the media site by [Netgen](https://netgen.io), with its site, Layouts, Content Browser, Site API and Tags
  packages, maintained for the 6.x line in their se7enxweb ports;
- the open source edition of the Ibexa DXP by Ibexa AS (formerly eZ Systems AS), the base of the Exponential
  Platform kernel;
- Symfony by Symfony SAS and its contributors, provided here through 7x Synergy.

Copyright (C) 1998 - 2026 Exponential Foundation and 7x; All rights reserved.

Copyright (C) 1999-2025 Ibexa AS (formerly eZ Systems AS). All rights reserved.

Copyright (C) 2013-2026 Netgen. All rights reserved.

Exponential Platform Nexus is open source software released under the
[GNU General Public License, version 2](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html), or any later
version, with ABSOLUTELY NO WARRANTY. Parts that come from Ibexa are also available under the Ibexa Business Use
License Agreement to holders of an Ibexa DXP subscription
([license terms](https://www.ibexa.co/software-information/licenses-and-agreements)). See [LICENSE](LICENSE) and
[COPYRIGHT](COPYRIGHT).

## Custom tags

Rich text custom tags come from the Exponential Platform custom tag library
([`se7enxweb/exponential-platform-custom-tags-bundle`](https://github.com/se7enxweb/exponential-platform-custom-tags-bundle), branch 6.x): ready-made tags with typed
attributes, nesting rules, English and German labels and accessible templates. See
[doc/custom-tags.md](doc/custom-tags.md) (Deutsch: [doc/ger-de/custom-tags.md](doc/ger-de/custom-tags.md)).
