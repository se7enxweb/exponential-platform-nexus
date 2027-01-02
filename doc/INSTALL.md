# Installing Exponential Platform Nexus: the short guide

> This copy lives on the `1.2.0.x` branch (Ibexa OSS 4.6, Symfony 5.4). The book covers every release line; the newest copy is on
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
| 1.3.0.x | `1.3.0.x` | Platform v5 | 7.4 | 8.4 or newer | no | 22 |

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
2. Install the demo content. On 1.3.0.x update the core package first: the locked `v5.0.7` does not create the Netgen
   Layouts tables, `v5.0.9` does ([chapter 4](book/04-installing.md#47-the-130x-line)).

   ```bash
   composer update se7enxweb/exponential-platform-dxp-core      # 1.3.0.x only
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

4. On 1.3.0.x, check that Composer's recipes did not remove the Exponential Platform Layouts bundles:
   `git diff config/bundles.php config/routes/` must show no removed `NetgenLayouts*` lines.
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
| Images missing after `composer update` (2.5 generation) | Recreate the storage link of step 4; [chapter 13.2](book/13-troubleshooting.md#132-composer-and-dependencies) |
| Anything else | The log: `var/logs/prod.log` (2.5 generation) or `var/log/prod.log`; then [chapter 13](book/13-troubleshooting.md) |

### Updating an older project

Deutsch: [ger-de/update-of-older-projects.md](ger-de/update-of-older-projects.md)

Do this in a copy of the project (development or test), not on the live server, and bring the result live with Git.

The packages of older projects have been replaced by their `se7enxweb` successors. During `composer update` Symfony
Flex then takes the files of the old packages out of the project and writes those of the new ones. It changes
`.env`, `.gitignore`, `config/bundles.php` and others, and entries of your own can get lost.
The steps are needed at a `composer update` of a 1.2 project as long as packages are still being replaced.
If `git status` in step 2 shows only `composer.lock` and `symfony.lock`, nothing was replaced: skip steps 3 and 4.

1. Commit your own files, but no databases and no uploaded files. Then take the requirements of the new version into
   your `composer.json` and commit that as well. Leave out names that your project does not have: if Git reports
   "pathspec ... did not match", it has done nothing, so repeat the command without that name.
   ```bash
   git status
   git add .env .env.dev .gitignore composer.json composer.lock symfony.lock config src templates assets translations
   git commit -m "Before the update"
   # edit composer.json (lines for projects from v1.2.0.8: see below the steps)
   git commit -m "composer.json of the new version" composer.json
   ```
2. Update, without the scripts for now, and look at what changed:
   ```bash
   composer update --no-scripts
   git status
   git diff
   ```
3. Put your files back. This also restores your own `APP_SECRET`: Flex adds another one at the end of `.env`, and the
   last one counts. Here too, leave out names that your project does not have: if Git reports "pathspec ... did not
   match", it has put nothing back, so repeat the command without that name.
   ```bash
   git checkout HEAD -- .env .env.dev .gitignore config src
   ```
4. Of the new files the project needs only `config/packages/synergy.yaml`. List the others (in Bash):
   ```bash
   new='assets config public/favicon.ico public/favicon.png src templates translations :!config/packages/synergy.yaml'
   git ls-files --others --exclude-standard -- $new
   ```
   Then move them to a folder beside the project:
   ```bash
   to=../added-by-the-update/$(date +%Y%m%d-%H%M%S)
   git ls-files -z --others --exclude-standard -- $new | while IFS= read -r -d '' f; do
       mkdir -p "$to/$(dirname "$f")" && mv "$f" "$to/$f"
   done
   ```
   The welcome page and its page layout (`templates/base.html.twig`, `templates/themes/standard/`) are among them; they
   do not belong in a Nexus project.

   Flex may also have created `public/.htaccess`, `public/index_cluster.php`, `public/index_rest.php` and
   `bin/install-legacy-links` in the copy. Git ignores these files. Do not copy them to the live site.

   Projects from v1.2.0.8 or older also need three things from v1.2.0.9. Without the first two the console stops with
   "Cannot autowire service". The first is this file:
   ```bash
   curl -f -o src/DependencyInjection/CompilerPass/ExponentialMediaInstallerArgumentsPass.php \
     https://raw.githubusercontent.com/se7enxweb/exponential-platform-nexus/v1.2.0.9/src/DependencyInjection/CompilerPass/ExponentialMediaInstallerArgumentsPass.php
   ```
   The second is this line in `src/Kernel.php`, below the line with `ExponentialInstallerTagPass`:
   ```php
   $container->addCompilerPass(new CompilerPass\ExponentialMediaInstallerArgumentsPass());
   ```
   The third is this line in `package.json`, directly below `"devDependencies": {`. Without it `composer ibexa-assets`
   stops with "item.node is not a function". Add only this line and keep the rest of your `package.json`:
   ```json
   "webpack-sources": "^3.6.0",
   ```
   This was tested with v1.2.0.8. Projects from v1.2.0.0 and v1.2.0.1 have an older `package.json` and no `yarn.lock`;
   the update from these two versions has not been tested.
5. Move the old cache away, check the console, let the scripts run, build the front end, and open a page of the
   site:
   ```bash
   mv var/cache/prod var/cache/prod.before-update
   [ ! -d var/cache/dev ] || mv var/cache/dev var/cache/dev.before-update
   php bin/console list
   composer install
   yarn install
   yarn build:prod
   composer ibexa-assets
   php bin/console cache:clear
   ```
   If all is well, commit:
   ```bash
   git add .env .env.dev .gitignore composer.json composer.lock symfony.lock package.json yarn.lock
   git add config src templates assets translations
   git commit -m "Updated packages"
   ```
6. On the live server fetch the result with Git. `symfony.lock` comes with it, so Flex leaves your files alone there. While
   the packages are being replaced the site cannot work, so switch to maintenance mode first:
   ```bash
   git pull
   composer install --no-scripts
   mv var/cache/prod var/cache/prod.before-update
   [ ! -d var/cache/dev ] || mv var/cache/dev var/cache/dev.before-update
   composer install
   yarn install
   yarn build:prod
   composer ibexa-assets
   php bin/console cache:clear
   git status
   ```

#### If Composer refuses the update: lines to take over

`composer update` stops with "Your requirements could not be resolved" in projects from older versions, because their
`composer.json` still has requirements that today's packages no longer meet. Get the `composer.json` of the current
version and compare. Your own packages and settings stay:
```bash
curl -f -o ../composer.new.json https://raw.githubusercontent.com/se7enxweb/exponential-platform-nexus/1.2.0.x/composer.json
diff composer.json ../composer.new.json
```

Projects from v1.2.0.8 need these changes:

| Section | Change |
|---|---|
| `require` | replace the line `se7enxweb/oss` by the line `se7enxweb/exponential-platform-dxp` of the new file |
| `require` | `"se7enxweb/site-legacy-bundle": "v2.0.0-p3"` |
| `conflict` | remove the line `ibexa/core` |

Then run `composer update --no-scripts` again.
The steps above were tested with v1.2.0.8.

#### If you have already updated

**If you have already updated without putting your files back**, `.env` may end with one or two blocks of default values,
and the last value counts. Look for them:
```bash
grep -nE '###[<>] se7enxweb/(exponential-platform-dxp|synergy) ###' .env
```
Each block reaches from its line with `###>` to its line with `###<`. Compare the values in it with the same names further
up in `.env`. If you have changed a value inside a block since then, or a name exists only there, carry it over. Then
delete each block, both marker lines included. Look at these names first; they count unless the
web server or `.env.local` sets them:
- `APP_ENV`: the block sets `dev`. A live site must run in `prod`.
- `MAILER_DSN`: the block sets `null://null`, and the site sends no mail.
- `APP_SECRET`: the value in the block has been in use since the update. After the repair your own value counts again, and
  signed-in users may have to sign in again.

Then take back the other changes. Flex may also have removed lines from `config/bundles.php` and files from `config`.
Without them the console stops, for example with "There is no extension able to load the configuration". Compare with your
last commit from before the update; `git log` shows its number:
```bash
git diff <number> -- .gitignore config src
```
Put back what is missing and take out the lines that are new. If you have not changed these files since then, one command
does both:
```bash
git checkout <number> -- .gitignore config src
```
If the line with `IbexaDoctrineMigrationsBundle` is new, look at the version of the core with
`composer show se7enxweb/exponential-platform-dxp-core`:
- From 4.6.33.10 on, the line may stay. The template has it too, from v1.2.0.19 on.
- With an older core it has to go: its command `ibexa:doctrine:migrations:diff` could write migrations that drop or
  change tables.

Do not run migration files that an older core generated.

Then do steps 4 and 5. If you have already committed the update, step 4 does not list the new files. This does, with
`$new` from step 4; move away those that are not your own:
```bash
git diff --name-only --diff-filter=A <number> -- $new
```

Keep the new `symfony.lock` and commit it. With it, Flex does not add the blocks again.

## 9. More

- [The book](book/README.md): every chapter, and which ones you need
- [Upgrading between lines](book/11-upgrading-between-lines.md), [migrating a site into Nexus](book/12-migrating-into.md)
- Issues: <https://github.com/se7enxweb/exponential-platform-nexus/issues>; security problems privately, as
  [SECURITY.md](../SECURITY.md) says
- License: [LICENSE.md](../LICENSE.md)
