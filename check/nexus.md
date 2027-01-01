# v6.0.0.5: corrected HTTP cache package, and the tables of three bundles

**Who should update now:** projects that use Symfony's HTTP cache with the user context and run PHP in worker mode, for example with FrankenPHP or Exponential Velocity. Cached pages could reach the wrong user there ([GHSA-wgcm-9hf2-993w](https://github.com/FriendsOfSymfony/FOSHttpCache/security/advisories/GHSA-wgcm-9hf2-993w), moderate). v6.0.0.4 has `friendsofsymfony/http-cache` 3.2.0; this release has the corrected 3.2.2.

**Who else is affected:** projects that were installed without the demo. Tables of three bundles were missing there. Creating an enabled user ended with an error, and so did saving content with tags or an enhanced selection. New projects have these tables now, and the commands below add them to existing ones.

An update of this template does not reach your project. It needs the commands below.

### Existing projects

Coming from v6.0.0.3 or an earlier version? Do the steps of [v6.0.0.4](https://github.com/se7enxweb/exponential-platform-nexus/releases/tag/v6.0.0.4) first.

**Back up the database first.** Migrations of the core and of the bundles run. They add tables that are missing and do not change your content.

Does your own code store files with the service `League\Flysystem\Filesystem` (`default_filesystem`)? Then first read "Files of your own code" below.

```bash
composer update friendsofsymfony/http-cache se7enxweb/exponential-platform-dxp-core se7enxweb/doctrine-schema se7enxweb/synergy se7enxweb/site-bundle se7enxweb/tagsbundle se7enxweb/enhanced-selection-bundle se7enxweb/information-collection-bundle se7enxweb/messenger --with-all-dependencies
php bin/console cache:clear
php bin/console ibexa:doctrine:migrations:migrate
php bin/console exponential:database:check
```

The last command only reads, and says if something is missing. On MySQL and MariaDB, add `--no-all-or-nothing` to the migrations if your project has `all_or_nothing` set. Then reload PHP (for example PHP-FPM) and clear the HTTP cache once, in Varnish too if you use it.

Does a separate Exponential use the same database too? Then run `php bin/console exponential:database:adopt --apply` in place of the migrations.

This shows that the tables are there, with the number of their rows:

```bash
php bin/console dbal:run-sql "SELECT (SELECT COUNT(*) FROM nguser_setting) AS users, (SELECT COUNT(*) FROM eztags) AS tags, (SELECT COUNT(*) FROM eztags_attribute_link) AS tag_links, (SELECT COUNT(*) FROM eztags_keyword) AS tag_keywords, (SELECT COUNT(*) FROM sckenhancedselection) AS selections, (SELECT COUNT(*) FROM ezinfocollection) AS forms"
```

If a command stops after the update, `cache:clear` included: see the table in section 8 of [INSTALL.md](https://github.com/se7enxweb/exponential-platform-nexus/blob/v6.0.0.5/doc/INSTALL.md).

### Files of your own code

The platform's own pictures and files are not affected. This concerns only code that stores files with `default_filesystem`.

Up to now these files were in `var/cache/<environment>/flysystem/`, where `cache:clear` removes them. New projects keep them in `var/storage/flysystem/`. Copy them **before** the next `cache:clear`, and before you merge this version into your project. Here for production, while nobody writes files:

```bash
mkdir -p var/storage/flysystem
cp -Rpn var/cache/prod/flysystem/. var/storage/flysystem/
```

An update with Composer does not change the folder. Merging this version changes it, and moves no files. [Chapter 10.10.1](https://github.com/se7enxweb/exponential-platform-nexus/blob/v6.0.0.5/doc/book/10-operations.md#10101-files-in-the-default-file-storage) says how to change the setting yourself.

### What changed

| Package | Before | Now |
|---|---|---|
| `friendsofsymfony/http-cache` | 3.2.0 | 3.2.2 |
| `se7enxweb/exponential-platform-dxp-core` | 6.0.0.6 | 6.0.0.9 |
| `se7enxweb/synergy` | 8.2.5 | 8.2.6 |
| `se7enxweb/doctrine-schema` | 6.0.0.3 | 6.0.0.6 |
| `se7enxweb/site-bundle` | 6.0.0 | 6.0.3 |
| `se7enxweb/tagsbundle` | 7.0.0 | 7.0.1 |
| `se7enxweb/enhanced-selection-bundle` | 7.0.0 | 7.0.2 |
| `se7enxweb/information-collection-bundle` | 5.0.2 | 5.0.4 |
| `se7enxweb/exp_request_shield` | 0.0.1.23 | 0.0.1.25 |
| `se7enxweb/doctrine-migrations` | 6.0.0.1 | 6.0.0.2 |
| `se7enxweb/i18n`, `se7enxweb/fieldtype-query` | 6.0.0.1 | 6.0.0.2 |
| `se7enxweb/exponential-platform-custom-tags-bundle` | development version | 6.0.0 |
| `ibexa/jms-translation-bundle` | 3.0.0 | replaced by `se7enxweb/jms-translation-bundle` 3.0.0.1 |

The core brings commands that check a database and copy a site to another database, and it can work on the database of an Exponential 6 installation. Please read its notes before you update: [6.0.0.7](https://github.com/se7enxweb/core/releases/tag/v6.0.0.7), [6.0.0.8](https://github.com/se7enxweb/core/releases/tag/v6.0.0.8), [6.0.0.9](https://github.com/se7enxweb/core/releases/tag/v6.0.0.9). The first of them tells what to do with migration files that an earlier version generated, the last one what changed for `doctrine:schema:drop`.

- Added: There is no fixed maximum number of content languages any more. 62 of them can be the main language of content. The languages beyond the 62 are switched on in the development version of Exponential; the core's guide [More than 62 content languages](https://github.com/se7enxweb/core/blob/v6.0.0.9/doc/content-languages.md) says how.

- Fixed: Mail works in new projects. The package `egulias/email-validator` was missing (`synergy` 8.2.6).
- Fixed: Files that your own code stores in the default file storage survive a cache clear in new projects (`config/packages/oneup_flysystem.yaml`).
- Fixed: The known limit of v6.0.0.4 is gone. A connection of your project to an Oracle or SQL Server database keeps Doctrine's own driver (`doctrine-schema`).
- Updated: The free build settings package 6.0.1 is used for the assets of the administration (`package.json`, `yarn.lock`).
- Updated: The lowest PHP version is 8.4.1. Packages of this template already needed it.
- Updated: The guides name how many content languages a site can have and the steps if the console stops after an update, in English and German.
- Added: The install tests store a file across a cache clear.

An update of the packages does not bring the files of the project. Take the files named above over from this release, or compare with yours.

### Tested

- New projects with the demo, with PHP 8.4, 8.5 and 8.6 on MariaDB, PostgreSQL and SQLite [[run with core 6.0.0.9]]
- [[existing projects]]
