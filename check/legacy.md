# v6.0.0.4: corrected HTTP cache package, and the tables of three bundles

**Who should update now:** projects that use Symfony's HTTP cache with the user context and run PHP in worker mode, for example with FrankenPHP or Exponential Velocity. Cached pages could reach the wrong user there ([GHSA-wgcm-9hf2-993w](https://github.com/FriendsOfSymfony/FOSHttpCache/security/advisories/GHSA-wgcm-9hf2-993w), moderate). v6.0.0.3 has `friendsofsymfony/http-cache` 3.2.0; this release has the corrected 3.2.2.

**Who else is affected:** projects that were installed without the demo. Tables of three bundles were missing there. Creating an enabled user ended with an error, and so did saving content with tags or an enhanced selection. New projects have these tables now, and the commands below add them to existing ones.

An update of this template does not reach your project. It needs the commands below.

### Existing projects

Coming from v6.0.0.2 or an earlier version? Do the steps of [v6.0.0.3](https://github.com/se7enxweb/exponential-platform-legacy/releases/tag/v6.0.0.3) first.

**Back up the database first.** One migration of the core and up to four of the bundles run.

Does your own code store files with the service `League\Flysystem\Filesystem` (`default_filesystem`)? Then first read "Files of your own code" below.

```bash
composer update friendsofsymfony/http-cache se7enxweb/exponential-platform-dxp-core se7enxweb/doctrine-schema se7enxweb/synergy se7enxweb/site-bundle se7enxweb/tagsbundle se7enxweb/enhanced-selection-bundle se7enxweb/information-collection-bundle --with-all-dependencies
php bin/console cache:clear
php bin/console ibexa:doctrine:migrations:migrate
```

On MySQL and MariaDB, add `--no-all-or-nothing` to the last command if your project has `all_or_nothing` set. Then reload PHP (for example PHP-FPM) and clear the HTTP cache once, in Varnish too if you use it.

This shows that the tables are there, with the number of their rows:

```bash
php bin/console dbal:run-sql "SELECT (SELECT COUNT(*) FROM nguser_setting) AS users, (SELECT COUNT(*) FROM eztags) AS tags, (SELECT COUNT(*) FROM eztags_attribute_link) AS tag_links, (SELECT COUNT(*) FROM eztags_keyword) AS tag_keywords, (SELECT COUNT(*) FROM sckenhancedselection) AS selections, (SELECT COUNT(*) FROM ezinfocollection) AS forms"
```

If a command stops after the update, `cache:clear` included: see [If the console stops after an update](https://github.com/se7enxweb/exponential-platform-legacy/blob/v6.0.0.4/INSTALL.md#if-the-console-stops-after-an-update).

### Files of your own code

The platform's own pictures and files are not affected. This concerns only code that stores files with `default_filesystem`.

Up to now these files were in `var/cache/<environment>/flysystem/`, where `cache:clear` removes them. New projects keep them in `var/storage/flysystem/`. Copy them **before** the next `cache:clear`, and before you merge this version into your project. Here for production, while nobody writes files:

```bash
mkdir -p var/storage/flysystem
cp -Rpn var/cache/prod/flysystem/. var/storage/flysystem/
```

An update with Composer does not change the folder. Merging this version changes it, and moves no files. [INSTALL.md](https://github.com/se7enxweb/exponential-platform-legacy/blob/v6.0.0.4/INSTALL.md#files-in-the-default-file-storage) says how to change the setting yourself.

### What changed

| Package | Before | Now |
|---|---|---|
| `friendsofsymfony/http-cache` | 3.2.0 | 3.2.2 |
| `se7enxweb/exponential-platform-dxp-core` | 6.0.0.6 | [[6.0.0.9]] |
| `se7enxweb/synergy` | 8.2.5 | 8.2.6 |
| `se7enxweb/doctrine-schema` | 6.0.0.4 | 6.0.0.6 |
| `se7enxweb/site-bundle` | 6.0.0 | 6.0.3 |
| `se7enxweb/tagsbundle` | 7.0.0 | 7.0.1 |
| `se7enxweb/enhanced-selection-bundle` | 7.0.0 | 7.0.2 |
| `se7enxweb/information-collection-bundle` | 5.0.2 | 5.0.4 |
| `se7enxweb/exp_request_shield` | 0.0.1.23 | 0.0.1.25 |
| `ibexa/jms-translation-bundle` | 3.0.0 | replaced by `se7enxweb/jms-translation-bundle` 3.0.0.1 |

The core brings commands that check a database and copy a site to another one, and it can work on the database of an Exponential 6 installation. Please read its notes before you update: [6.0.0.7](https://github.com/se7enxweb/core/releases/tag/v6.0.0.7), [6.0.0.8](https://github.com/se7enxweb/core/releases/tag/v6.0.0.8), [[6.0.0.9, link]]. The first of them tells what to do with migration files that an earlier version generated.

- Fixed: Mail works in new projects. The package `egulias/email-validator` was missing (`synergy` 8.2.6).
- Fixed: Files that your own code stores in the default file storage survive a cache clear in new projects (`config/packages/oneup_flysystem.yaml`).
- Fixed: If a real folder is in the place of a link to the Exponential kernel, `bin/install-legacy-links` says which one and what to do. It never moves or removes the folder.
- Fixed: The welcome page spells Exponential right and names Ibexa, the Exponential Foundation and 7x.
- Updated: The lowest PHP version is 8.4.1. Packages of this template already needed it.
- Updated: The guides name the supported databases, the largest number of content languages (62) and the steps if the console stops after an update, in English and German. SQL Server and Oracle are in preparation.
- Added: The install tests create a user who signs in to the Exponential administration, check the tables of the bundles and store a file across a cache clear. Composer's security check stays on.

An update of the packages does not bring the files of the project. Take the files named above over from this release, or compare with yours.

### Tested

- New projects with PHP 8.4, 8.5 and 8.6 on MySQL, MariaDB, PostgreSQL and SQLite [[run with core 6.0.0.9]]
- [[existing projects]]
