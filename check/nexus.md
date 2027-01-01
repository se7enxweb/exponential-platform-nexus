# 1.3.0.21: stored files survive a cache clear, and every new project can create users

**Who is affected:**

- Projects whose own code stores files with the service `League\Flysystem\Filesystem` (`default_filesystem`). The folder was in the cache, and `cache:clear` removed the files. New projects keep them in `var/storage/flysystem/`.
- Projects that were installed without the demo. The table `nguser_setting` was missing there, and creating an enabled user ended with an error, although the user was stored. Every install type creates the table now.

An update of this template does not reach your project. It needs the steps below.

### Existing projects

- **Does your own code store files with the service `League\Flysystem\Filesystem` (`default_filesystem`)?** Then copy them **before** the update, before you merge this version into your project, and before the next `cache:clear`. Merging changes the folder to `var/storage/flysystem/`, but it does not move the files. Here for production, while nobody writes files:

  ```bash
  mkdir -p var/storage/flysystem
  cp -Rpn var/cache/prod/flysystem/. var/storage/flysystem/
  ```

  An update with Composer alone does not change the folder. Your code then still looks in `var/cache/prod/flysystem/`, where `cache:clear` removes the files. [Chapter 10.10.1](https://github.com/se7enxweb/exponential-platform-nexus/blob/1.3.0.21/doc/book/10-operations.md#10101-files-in-the-default-file-storage) says how to change the setting. The platform's own pictures and files are not affected.

Back up the database, then:

```bash
composer config allow-plugins.php-http/discovery false
composer update se7enxweb/site-bundle se7enxweb/synergy se7enxweb/tagsbundle se7enxweb/post-install se7enxweb/fieldtype-richtext se7enxweb/admin-ui se7enxweb/core-persistence se7enxweb/i18n --with-dependencies
php bin/console cache:clear
php bin/console ngsite:database:create-tables
yarn ibexa:build
```

The first command stops a plugin that adds a package to your `composer.json` on its own. `ngsite:database:create-tables` adds the table if it is missing, and enters the users that are enabled already. A table that exists stays as it is. This shows that the table is there:

```bash
php bin/console dbal:run-sql "SELECT COUNT(*) AS users FROM nguser_setting"
```

Then reload PHP (for example PHP-FPM). There is no other change of the database.

If your project is older than 1.3.0.20, follow the notes of [1.3.0.20](https://github.com/se7enxweb/exponential-platform-nexus/releases/tag/1.3.0.20) first. They correct a security advisory.

### Other changes

- Updated: `se7enxweb/site-bundle` 5.1.4, before 5.1.2 ([notes](https://github.com/se7enxweb/site-bundle/releases/tag/v5.1.4)). If the table is missing, a user is created all the same, and the log names the command that adds it. The keys for a forgotten password are read from the table that Exponential Platform 5 uses.
- Fixed: If a real folder is in the place of a link to the Exponential kernel, `bin/install-legacy-links` says which one and what to do. It never moves or removes the folder.
- Fixed: `composer update` no longer adds a package to `composer.json` on its own. For existing projects, the commands above set it.
- Updated: `symfony.lock` has the entries of the packages that the template already contains, so an update does not set them up a second time.
- Updated: The guide for backups names the folder for stored files (`doc/book/10-operations.md`, 10.10).
- Added: The install tests store a file across a cache clear and check the script for the links.

An update of the packages does not bring the files of the project. Take the files named above over from this release, or compare with yours.

### Tested

- New projects with the demo, with PHP 8.4, 8.5 and 8.6 on MariaDB, PostgreSQL and SQLite
- [[existing projects]]
