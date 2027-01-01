# Installing Exponential Platform Nexus: the short guide

> This copy lives on the `6.x` branch (Nexus 6: DXP v3.0, Ibexa 6, Symfony 8 through 7x Synergy 8). This guide covers the
> lines 1.0.0.x to 1.3.0.x; for Nexus 6 follow [the README](../README.md) and [doc/sevenx/INSTALL.md](sevenx/INSTALL.md).
> The newest copy is on
> master: <https://github.com/se7enxweb/exponential-platform-nexus/blob/master/doc/INSTALL.md>

This page gets a working Exponential Platform Nexus installation with the demo site on any of the four lines, in the
fewest steps that are safe. Every step links to the chapter of [the book](book/README.md) that explains it, lists
the options and says what can go wrong. For a production site, read the book's chapters on serving the site
([6](book/06-serving-the-site.md)) and security hardening ([14](book/14-security-hardening.md)) before going live.

## 1. Pick a line

| Line | Branch | Platform | Symfony | PHP | Legacy kernel | Node.js |
|---|---|---|---|---|---|---|
| 2.5 generation (1.0.0.x) | `master`, also `1.0.0.x` | eZ Platform 2.5 | 3.4 | 8.1 or newer | yes | 22 on `master`, 20 on `1.0.0.x` (`.nvmrc`); the scripts set `NODE_OPTIONS=--openssl-legacy-provider` |
| 1.1.0.x | `1.1.0.x` | Platform 3.3 | 5.4 | 8.0 or newer | yes | 18 or 20 |
| 1.2.0.x | `1.2.0.x` | Ibexa OSS 4.6 | 5.4 | 8.2 or newer | yes | 18 |
| 1.3.0.x | `1.3.0.x` | Platform v5 | 7.4 | 8.4 or newer | yes (since 1.3.0.12) | 22 |
| Nexus 6 | `6.x` | DXP v3.0 (Ibexa 6) | 8 (7x Synergy 8) | 8.4 to 8.7 | yes | 22 |

A new project without legacy code should start on 1.3.0.x. Choose an older line when you need the legacy kernel
(Exponential 6) beside the Symfony stack, or when you move a site of that platform generation into Nexus.
Details: [chapter 1](book/01-introduction.md), [chapter 2](book/02-requirements.md).

## 2. Requirements at a glance

- **PHP** at the version of your line, with at least `ctype`, `curl`, `dom`, `fileinfo`, `gd` (or `imagick` in
  addition), `iconv`, `intl`, `mbstring`, `opcache`, `sockets`, `pdo` with the driver of your database (`pdo_mysql`,
  `pdo_pgsql`, or `pdo_sqlite` and `sqlite3`), `simplexml`, `tokenizer`, `xml`, `xmlreader`, `xmlwriter`, `xsl` and
  `zip`; `apcu` for the 2.5 generation's configuration as shipped; `date.timezone` set. The complete list per line,
  with the reason for each extension, is in [chapter 2](book/02-requirements.md).
- **A database**: MySQL or MariaDB with `utf8mb4`, PostgreSQL, or SQLite ([chapter 7](book/07-databases.md)).
- **Composer 2**, **Node.js** at the version above and **Yarn 1** (or npm).
- **A web server**: Exponential Velocity (recommended), or Apache or nginx with PHP-FPM
  ([chapter 6](book/06-serving-the-site.md)).

## 3. Create the database

MySQL or MariaDB:

```sql
CREATE DATABASE nexus CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_520_ci;
CREATE USER 'nexus'@'localhost' IDENTIFIED BY 'change-me';
GRANT ALL PRIVILEGES ON nexus.* TO 'nexus'@'localhost';
```

PostgreSQL (make the application user the owner; on PostgreSQL 15 and later a plain `GRANT` on the database does not
allow it to create tables):

```bash
sudo -u postgres psql -c "CREATE USER nexus WITH PASSWORD 'change-me';"
sudo -u postgres psql -c "CREATE DATABASE nexus OWNER nexus ENCODING 'UTF8';"
```

SQLite needs no server; the file is named in the configuration ([chapter 7](book/07-databases.md)).

## 4. Get the code

```bash
git clone -b 1.3.0.x https://github.com/se7enxweb/exponential-platform-nexus.git nexus   # or master, 1.1.0.x, 1.2.0.x, 1.0.0.x
cd nexus
git checkout 1.3.0.6            # the newest tag of the line: git tag -l '1.3.0.*' --sort=version:refname
composer install                # the 2.5 generation: composer install --keep-vcs --ignore-platform-reqs
```

Always name the branch: a clone without `-b` gives `master`, the 2.5 generation. Run Composer with the same PHP
version the site will use. The Composer scripts publish assets and, on the lines with the legacy kernel, install it
into `ezpublish_legacy/` and link the project's legacy files into it.

The releases of 2026-10-05 (`v2.5.0.7`, `1.0.0.11`, `v1.1.0.8`, `v1.2.0.1`, `1.3.0.6`) carry fixes that matter for a
public site: the `dev.` host switch and the cache handling of `AppCache` on the 2.5 generation, trusted proxies and
the Symfony HTTP cache proxy on 1.1.0.x to 1.3.0.x. Install from one of them or newer, not from an older tag;
[chapter 1](book/01-introduction.md#the-fixes-of-5-october-2026) lists what the older releases lack.

With `composer create-project` instead of a clone, **always give a version**
(`se7enxweb/exponential-platform-nexus:1.3.0.6`, `:v1.2.0.1`, `:v1.1.0.8`, `:1.0.0.11`, `:v2.5.0.7`): without one,
Composer installs the upstream Media Site 3.1.6, which Packagist lists under the same name. Details:
[chapter 3](book/03-getting-the-code.md).

## 5. Install

### The 2.5 generation (`master`)

1. Edit `app/config/parameters.yml` (created from `parameters.yml.dist` by `composer install`): the `env(DATABASE_*)`
   values and `env(SYMFONY_SECRET)`. Generate the secret with `openssl rand -hex 32`; the shipped placeholder is public.
   Check that `ngsite.default.locations.tree_root.id` is `168`, the root of the CJW content: `master` and `v2.5.0.7` ship
   168 (an older `master` shipped 2), and `v2.5.0.6` does not define it at all
   ([chapter 4](book/04-installing.md#step-1-database-settings-in-parametersyml)).
2. Install the demo content:

   ```bash
   php bin/console ezplatform:install cjw-exponential-media
   ```

   `cjw-exponential-media` installs the CJW demo ("JAC Example", German and English) from the package
   `se7enxweb/cjw-exponential-media-site-data`. The kernel also offers `exponential-oss`, a clean repository without
   demo content. The `1.0.0.x` branch uses other types ([chapter 4](book/04-installing.md)).
3. Build the site theme (Webpack 4; the npm scripts of the branch set the OpenSSL option current Node.js needs):

   ```bash
   nvm use                 # .nvmrc
   npm install
   npm run build:prod      # or: yarn install && yarn build:prod
   ```

   The `package.json` of the release `v2.5.0.6` lacks that option; there, run
   `NODE_OPTIONS=--openssl-legacy-provider npm run build:prod`, or the build stops with `ERR_OSSL_EVP_UNSUPPORTED`.

4. Link the project's legacy files into the legacy kernel, which Composer replaces on every update:

   ```bash
   ln -s ../../src/AppBundle/ezpublish_legacy/extension/app ezpublish_legacy/extension/app
   mv ezpublish_legacy/var/site/storage ezpublish_legacy/var/site/storage-empty
   ln -s ../../../src/AppBundle/ezpublish_legacy/var/site/storage ezpublish_legacy/var/site/storage
   ln -s ../../src/AppBundle/Resources/public web/bundles/app
   ```

   A link that already exists was made by a Composer script; leave it. Repeat the storage link after every
   `composer update` that updates `se7enxweb/exponential`.
5. Make `var/`, `web/var/` and `ezpublish_legacy/var/` writable for the web server's user, and clear the cache as that
   user (not as root):

   ```bash
   sudo setfacl -R  -m u:www-data:rwX -m u:$(whoami):rwX var web/var ezpublish_legacy/var
   sudo setfacl -dR -m u:www-data:rwX -m u:$(whoami):rwX var web/var ezpublish_legacy/var
   sudo -u www-data php bin/console cache:clear --env=prod
   ```

6. Replace the demo host names in `app/config/ezplatform_siteaccess.yml` (`Map\Host`) and `app/config/http_cache.yml`
   with yours. The siteaccesses are `de` (default), `en`, `admin`, `ngadminui` and `legacy_admin`.

The document root is `web/` and the front controller `web/app.php`. Full walk-through: [chapter 4](book/04-installing.md).

### 1.1.0.x, 1.2.0.x and 1.3.0.x

1. Create `.env.local` with at least:

   ```dotenv
   APP_ENV=prod
   APP_SECRET=<output of: openssl rand -hex 32>
   DATABASE_URL="mysql://nexus:change-me@127.0.0.1:3306/nexus?serverVersion=8.0&charset=utf8mb4"
   JWT_PASSPHRASE=<another random value>
   ```

   The shipped `.env` sets `APP_ENV=dev` and placeholder secrets (an empty `APP_SECRET` on 1.3.0.x). Set `APP_ENV`
   here before installing, so that the console and the web server agree (since 1.3.0.5 the linked `public/.htaccess`
   forces `prod` for web requests). On SQLite,
   `DATABASE_URL="sqlite:///%kernel.project_dir%/var/data_%kernel.environment%.db"` and
   `MESSENGER_TRANSPORT_DSN=sync://` ([chapter 7](book/07-databases.md)). On 1.1.0.x and 1.2.0.x the
   `exponential-media` type ships its extra schema for SQLite only; on MySQL or PostgreSQL use SQLite for the demo or
   the `netgen-media` type ([chapter 4](book/04-installing.md#45-the-110x-line)).
2. Install the demo content. On 1.3.0.6 and older, update two packages first. The locked core `v5.0.7` does not
   create the Exponential Platform Layouts tables (`v5.0.9` does), and its SQLite and PostgreSQL demo data store `\n` instead of
   line breaks, which breaks the images, the rich text, the sign-in of the admin user and the reindex (`v5.0.11`
   fixes it). The locked `se7enxweb/site-bundle` answers every page with an error 500 (fixed on its `5.0.x` branch).
   From 1.3.0.8 the lock file carries the fixed versions (1.3.0.7 was tagged before its lock file was updated and still needs this step) ([chapter 4](book/04-installing.md#47-the-130x-line)).

   ```bash
   composer update se7enxweb/exponential-platform-dxp-core se7enxweb/site-bundle   # 1.3.0.6 and older only
   php bin/console exponential:install exponential-media --no-interaction
   ```

3. Build and generate:

   ```bash
   nvm use                                         # Node.js from .nvmrc
   yarn install
   yarn build:prod                                 # the site theme
   php bin/console assets:install --symlink --relative public
   make ibexa-assets                               # admin assets (1.1.0.x: yarn ez; 1.2.0.x, 1.3.0.x: composer ibexa-assets)
   php bin/console lexik:jwt:generate-keypair
   php bin/console ibexa:graphql:generate-schema
   php bin/console cache:clear
   ```

4. On 1.3.0.x, check that Composer's recipes did not remove the Exponential Platform Layouts bundles. A project made with
   `composer create-project` has no `.git`, so check the files themselves:

   ```bash
   grep -cE 'NetgenLayouts(Admin)?Bundle::class' config/bundles.php     # must print 2
   ls config/routes/netgen_layouts.yaml                                 # must exist
   ```

   In a clone, `git diff config/bundles.php config/routes/` must show no removed `NetgenLayouts*` lines. To be able to
   use `git diff` after later Composer runs, put a new `create-project` directory under version control at once:
   `git init && git add -A && git commit -m "Initial import"`.
5. Make `var/` and `public/var/` writable for the web server's user, as above.

The document root is `public/`. The siteaccesses are `fh_eng` (default), `bold_eng`, `bold_ger` and the admin
siteaccess `adminui` (`/adminui/`); 1.1.0.x and 1.2.0.x also have `ngadminui` and `legacy_admin`. Full walk-through
per line: [chapter 4](book/04-installing.md).

## 6. Serve the site

- **Exponential Velocity**, the recommended way: one process that serves HTTP and HTTPS and runs PHP itself
  ([chapter 6](book/06-serving-the-site.md)).
- **Apache or nginx with PHP-FPM**: examples in [doc/apache2](apache2/) and [doc/nginx](nginx/); `netgen-site*` for
  the 2.5 generation (`web/`), `media-site*` for the later lines (`public/`). Adapt them as chapter 6 describes.

For a quick look on a development machine, `symfony server:start` serves `public/` on the later lines.

### OPcache

PHP keeps compiled files in OPcache. With PHP's default values it is too small for the Platform and Exponential in one
project: it fills up, and the files that no longer fit are compiled again for every request. Set in the `php.ini` of
PHP-FPM:

```ini
opcache.memory_consumption=512
opcache.interned_strings_buffer=64
opcache.max_accelerated_files=20000
```

Then restart PHP-FPM. In our tests with PHP 8.5, the demo content and the pages of both administrations, a project used
up to 315 MB, 49 MB of it for strings, and 13,500 keys.

PHP-FPM takes this memory once for each main process, and all sites and pools of that process share it. With several
such projects on one PHP-FPM, set higher values. The server needs that memory free.

To see whether the values are enough, put this file into `public/`, for example as `opcache-status.php`, and open it
after the site has been in use for a while. Anyone can read it while it is there, so move it out of `public/` right
afterwards. It only works where the web server runs PHP files in `public/` other than `index.php`:

```php
<?php
header('Content-Type: text/plain');
print_r(opcache_get_status(false));
```

- `cache_full` is empty (false).
- `free_memory` is above 0, under `memory_usage` and under `interned_strings_usage`.
- `num_cached_keys` is below `max_cached_keys`.
- `oom_restarts` and `hash_restarts` are 0.

If one of them is not so, raise the value that belongs to it. The command line has an OPcache of its own, so `php -i`
does not show the one of the web server.

## 7. First login and the next steps

- Sign in to the administration interface as `admin` with the password the project README gives for the demo data,
  and **change it at once**.
- Before going live: production environment, real secrets, admin access restricted, trusted proxies, HTTP cache
  rules, security headers ([chapter 14](book/14-security-hardening.md) and its checklist).
- Cron, workers, caches, backups: [chapter 10](book/10-operations.md).

## 8. When something goes wrong

| Symptom | Where to look |
|---|---|
| Composer refuses the PHP version | Run Composer with the site's PHP; [chapter 13.2](book/13-troubleshooting.md#132-composer-and-dependencies) |
| `EntrypointNotFoundException ... "photoswipe-init"` | The site theme was not built; [chapter 13.3](book/13-troubleshooting.md#133-front-end-build) |
| `ERR_OSSL_EVP_UNSUPPORTED` during the build (2.5 generation) | Use the npm scripts, which set the OpenSSL option; [chapter 13.3](book/13-troubleshooting.md#133-front-end-build) |
| `Unable to create the store directory` | `var/` not writable for the web server; [chapter 13.8](book/13-troubleshooting.md#138-files-and-permissions) |
| The new project's `composer.json` says `"name": "netgen/media-site"` | `create-project` ran without a version and installed upstream; start again with a version ([chapter 3](book/03-getting-the-code.md#31-branches-tags-and-packagist-versions)) |
| `no such table: nglayouts_...` during the install (1.3.0.x) | Update `se7enxweb/exponential-platform-dxp-core` to `v5.0.9`; [chapter 4.7](book/04-installing.md#47-the-130x-line) |
| The site shows an empty database while the console works (SQLite) | Web and console use different `APP_ENV`; [chapter 4.10](book/04-installing.md#410-what-can-go-wrong-across-lines) |
| `Container extension "netgen_layouts" is not registered` (1.3.0.x) | Restore `config/bundles.php`; [chapter 13.6](book/13-troubleshooting.md#136-exponential-platform-layouts) |
| After `composer update` on line 6, every command stops, `cache:clear` included, with `Argument #… must be of type …` | The container from before the update calls a new class with the old arguments. Move it away: `mv var/cache/prod var/cache/prod.old`, then `php bin/console cache:clear --env=prod`, then reload PHP (PHP-FPM, Apache or Exponential Velocity) |
| After `composer update` on line 6, every command and page stops with `There is no extension able to load the configuration for "jms_translation"` | Symfony Flex removed the bundle's line while Composer exchanged `ibexa/jms-translation-bundle` for `se7enxweb/jms-translation-bundle`. Put `JMS\TranslationBundle\JMSTranslationBundle::class => ['all' => true],` back into `config/bundles.php`, then move `var/cache/prod` away as in the row above. Deutsch: [console-after-update.md](ger-de/console-after-update.md) |
| Images missing after `composer update` (2.5 generation) | Recreate the storage link of step 4; [chapter 13.2](book/13-troubleshooting.md#132-composer-and-dependencies) |
| Anything else | The log: `var/logs/prod.log` (2.5 generation) or `var/log/prod.log`; then [chapter 13](book/13-troubleshooting.md) |

## 9. More

- [The book](book/README.md): every chapter, and which ones you need
- [Upgrading between lines](book/11-upgrading-between-lines.md), [migrating a site into Nexus](book/12-migrating-into.md)
- Issues: <https://github.com/se7enxweb/exponential-platform-nexus/issues>; security problems privately, as
  [SECURITY.md](https://github.com/se7enxweb/exponential-platform-nexus/blob/master/SECURITY.md) says
- License: [LICENSE.md](https://github.com/se7enxweb/exponential-platform-nexus/blob/master/LICENSE.md)
