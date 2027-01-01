# v6.0.0.4: corrected database check, rich text and HTTP cache

**Please do this first:** did you update the core yourself to 6.0.0.7, 6.0.0.8 or 6.0.0.9, and follow the advice of `exponential:database:check` to set `names: exponential`? In a project like this one the advice is wrong, and the site looks empty. Nothing is lost. Remove the line `names: exponential` under `ibexa.shared_database` from `config/packages/ibexa.yaml` and run `php bin/console cache:clear`. Do not enter content before that, and do not run `exponential:install`. Core 6.0.0.10 gives the right advice; its [notes](https://github.com/se7enxweb/core/releases/tag/v6.0.0.10) say more. Does a separate Exponential share the database, and did you set the line for that? Then leave it.

**Who should update now:** sites whose editors work with rich text.

- In a project with Exponential inside, on MySQL, MariaDB or PostgreSQL, making a draft, saving, publishing and creating content in Exponential could stop with a PHP type error, if the content type has a rich text field. The [notes of fieldtype-richtext 6.0.0.3](https://github.com/se7enxweb/fieldtype-richtext/releases/tag/v6.0.0.3) say when.
- Stored rich text that is not valid XML, for example from an import, was replaced by an empty document when the content was edited or copied. It stays as it is now ([6.0.0.2](https://github.com/se7enxweb/fieldtype-richtext/releases/tag/v6.0.0.2)). Text that an earlier version already replaced does not come back: look for it in older versions of the content item or in a backup.

**Who should also update now:** sites that use Symfony's HTTP cache and whose server keeps the application in memory between requests, for example FrankenPHP in worker mode. There, a visitor could get a cached page that was made for a user with other rights ([GHSA-wgcm-9hf2-993w](https://github.com/FriendsOfSymfony/FOSHttpCache/security/advisories/GHSA-wgcm-9hf2-993w), moderate). Sites behind Varnish are not affected by it. v6.0.0.3 has `friendsofsymfony/http-cache` 3.2.0; this release has the corrected 3.2.2.

**Who else is affected:** projects that were installed without the demo. Tables of three bundles were missing there. Creating an enabled user ended with an error, and so did saving content with tags or an enhanced selection. New projects have these tables now, and the commands below add them to existing ones.

An update of this template does not reach your project. It needs the commands below.

### Existing projects

- **Does your own code store files with the service `League\Flysystem\Filesystem` (`default_filesystem`)?** Then copy them **before** the update, before you merge this version into your project, and before the next `cache:clear`. Merging changes the folder to `var/storage/flysystem/`, but it does not move the files. Here for production, while nobody writes files:

  ```bash
  mkdir -p var/storage/flysystem
  cp -Rpn var/cache/prod/flysystem/. var/storage/flysystem/
  ```

  An update with Composer alone does not change the folder. Your code then still looks in `var/cache/prod/flysystem/`, where `cache:clear` removes the files. [INSTALL.md](https://github.com/se7enxweb/exponential-platform-legacy/blob/v6.0.0.4/INSTALL.md#files-in-the-default-file-storage) says how to change the setting. The platform's own pictures and files are not affected.

Coming from v6.0.0.2 or an earlier version? Do the steps of [v6.0.0.3](https://github.com/se7enxweb/exponential-platform-legacy/releases/tag/v6.0.0.3) first.

**Back up the database first.** Migrations of the core and of the bundles run. They add tables that are missing and do not change your content.

```bash
composer update friendsofsymfony/http-cache se7enxweb/exponential-platform-dxp-core se7enxweb/doctrine-schema se7enxweb/synergy se7enxweb/site-bundle se7enxweb/tagsbundle se7enxweb/enhanced-selection-bundle se7enxweb/information-collection-bundle se7enxweb/messenger se7enxweb/fieldtype-richtext se7enxweb/richtext-datatype-bundle se7enxweb/admin-ui se7enxweb/user se7enxweb/core-persistence se7enxweb/i18n se7enxweb/post-install --with-all-dependencies
php bin/console cache:clear
php bin/console ibexa:doctrine:migrations:migrate
composer run-script ibexa-assets
yarn ibexa:build
php bin/console exponential:database:check
```

The last command only reads, and says if something is missing. On MySQL and MariaDB, add `--no-all-or-nothing` to the migrations if your project has `all_or_nothing` set. Then reload PHP (for example PHP-FPM) and clear the HTTP cache once, in Varnish too if you use it.

Does a separate Exponential use the same database too? Then run `php bin/console exponential:database:adopt --apply` in place of the migrations.

This shows that the tables are there, with the number of their rows:

```bash
php bin/console dbal:run-sql "SELECT (SELECT COUNT(*) FROM nguser_setting) AS users, (SELECT COUNT(*) FROM eztags) AS tags, (SELECT COUNT(*) FROM eztags_attribute_link) AS tag_links, (SELECT COUNT(*) FROM eztags_keyword) AS tag_keywords, (SELECT COUNT(*) FROM sckenhancedselection) AS selections, (SELECT COUNT(*) FROM ezinfocollection) AS forms"
```

**If you send PURGE or refresh requests through a proxy:** Symfony's HTTP cache now looks at the address of the sender, no longer only at the address of the proxy. Such requests are refused unless the proxy is a trusted proxy and the address of the sender is allowed. The [notes of the library](https://github.com/FriendsOfSymfony/FOSHttpCache/releases/tag/3.2.2) say what to set.

If a command stops after the update, `cache:clear` included: see [If the console stops after an update](https://github.com/se7enxweb/exponential-platform-legacy/blob/v6.0.0.4/INSTALL.md#if-the-console-stops-after-an-update).

### What changed

| Package | Before | Now |
|---|---|---|
| `friendsofsymfony/http-cache` | 3.2.0 | 3.2.2 |
| `se7enxweb/exponential-platform-dxp-core` | 6.0.0.6 | 6.0.0.10 |
| `se7enxweb/synergy` | 8.2.5 | 8.2.7 |
| `se7enxweb/doctrine-schema` | 6.0.0.4 | 6.0.0.6 |
| `se7enxweb/site-bundle` | 6.0.0 | 6.0.3 |
| `se7enxweb/tagsbundle` | 7.0.0 | 7.0.1 |
| `se7enxweb/enhanced-selection-bundle` | 7.0.0 | 7.0.2 |
| `se7enxweb/information-collection-bundle` | 5.0.2 | 5.0.4 |
| `se7enxweb/fieldtype-richtext` | 6.0.0.1 | 6.0.0.3 |
| `se7enxweb/admin-ui` | 6.0.0.1 | 6.0.0.3 |
| `se7enxweb/user` | 6.0.0.1 | 6.0.0.4 |
| `se7enxweb/messenger` | 6.0.0.1 | 6.0.0.3 |
| `se7enxweb/core-persistence` | 6.0.0.1 | 6.0.0.2 |
| `se7enxweb/post-install` | 6.0.0.3 | 6.0.0.6 |
| `se7enxweb/layouts-core` | 2.0.1 | 2.0.2 |
| `se7enxweb/layouts-ibexa` | 3.0.0 | 3.0.2 |
| `se7enxweb/ibexa-search-extra` | 5.0.0 | 5.0.1 |
| `se7enxweb/legacy-bridge` | 6.0.4 | 6.0.5 |
| `se7enxweb/eztags` | 2.4.38 | 2.4.40 |
| `se7enxweb/exp_request_shield` | 0.0.1.23 | 0.0.1.25 |
| `se7enxweb/richtext-datatype-bundle` | 6.0.0 | 6.0.1 |
| `se7enxweb/site-legacy-bundle` | 6.0.1 | 6.0.2 |
| `se7enxweb/i18n`, `se7enxweb/fieldtype-query` | 6.0.0.1 | 6.0.0.2 |
| `se7enxweb/exponential-platform-custom-tags-bundle` | development version | 6.0.0 |
| `ibexa/jms-translation-bundle` | 3.0.0 | replaced by `se7enxweb/jms-translation-bundle` 3.0.0.1 |
| Other packages of 7x | | newest release of their line, see `composer.lock` |

The core brings commands that check a database and copy a site to another database, and it can work on the database of an Exponential 6 installation. Please read its notes before you update: [6.0.0.7](https://github.com/se7enxweb/core/releases/tag/v6.0.0.7), [6.0.0.8](https://github.com/se7enxweb/core/releases/tag/v6.0.0.8), [6.0.0.9](https://github.com/se7enxweb/core/releases/tag/v6.0.0.9), [6.0.0.10](https://github.com/se7enxweb/core/releases/tag/v6.0.0.10). The notes of 6.0.0.7 tell what to do with migration files that an earlier version generated, and those of 6.0.0.9 what changed for `doctrine:schema:drop`.

- Added: There is no fixed maximum number of content languages any more. 62 of them can be the main language of content. The languages beyond the 62 are switched on in the development version of Exponential; the core's guide [More than 62 content languages](https://github.com/se7enxweb/core/blob/v6.0.0.10/doc/content-languages.md) says how. Do not switch them on yet for a public site on Oracle, SQL Server or MongoDB.
- Fixed: The administration no longer shows an error on every page if the site has no content type for folders or images. The log names what is missing (`admin-ui`).
- Fixed: A search for a text with %, _ or a backslash finds it on SQLite too (`core-persistence`).
- Updated: `nglayouts:import` ends with exit status 1 if anything was refused. Before, it ended with 0. Look at your scripts if they use it (`layouts-core` 2.0.2).
- Fixed: Files that your own code stores in the default file storage survive a cache clear in new projects (`config/packages/oneup_flysystem.yaml`).
- Fixed: If a real folder is in the place of a link to the Exponential kernel, `bin/install-legacy-links` says which one and what to do. It never moves or removes the folder.
- Fixed: The welcome page spells Exponential right and names Ibexa, the Exponential Foundation and 7x.
- Updated: The lowest PHP version is 8.4.1. Packages of this template already needed it.
- Updated: The guides name the supported databases, how many content languages a site can have and the steps if the console stops after an update, in English and German. SQL Server and Oracle are in preparation.
- Added: The install tests create a user who signs in to the Exponential administration, check the tables of the bundles and store a file across a cache clear. Composer's security check stays on.

An update of the packages does not bring the files of the project. Take the files named above over from this release, or compare with yours.

### Tested

- New projects with PHP 8.4, 8.5 and 8.6 on MySQL, MariaDB, PostgreSQL and SQLite [[run with core 6.0.0.10]]
- [[existing projects]]
