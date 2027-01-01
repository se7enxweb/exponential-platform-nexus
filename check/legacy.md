# v5.0.3.17: rich text and mail corrected, and every new project can create users

**Who should update now:** every project of line 5 on MySQL, MariaDB or PostgreSQL. In the Exponential administration, making a draft, saving, publishing and creating content stopped with a PHP type error there, as soon as the content type had a rich text field. And on every database, stored rich text that was damaged, for example by an import, was replaced by an empty document when the content was edited. The text is kept now.

**Who else is affected:**

- New projects could not send mail. The package `egulias/email-validator` was missing, and sending stopped with an error.
- Projects that were installed without the demo. The table `nguser_setting` was missing there, and creating an enabled user ended with an error, although the user was stored.
- Projects whose own code stores files with the service `League\Flysystem\Filesystem` (`default_filesystem`). The folder was in the cache, and `cache:clear` removed the files. New projects keep them in `var/storage/flysystem/`.

An update of this template does not reach your project. It needs the steps below.

### Existing projects

- **Does your own code store files with the service `League\Flysystem\Filesystem` (`default_filesystem`)?** Then copy them **before** the update, before you merge this version into your project, and before the next `cache:clear`. Merging changes the folder to `var/storage/flysystem/`, but it does not move the files. Here for production, while nobody writes files:

  ```bash
  mkdir -p var/storage/flysystem
  cp -Rpn var/cache/prod/flysystem/. var/storage/flysystem/
  ```

  An update with Composer alone does not change the folder. Your code then still looks in `var/cache/prod/flysystem/`, where `cache:clear` removes the files. [INSTALL.md](https://github.com/se7enxweb/exponential-platform-legacy/blob/v5.0.3.17/INSTALL.md#files-in-the-default-file-storage) says how to change the setting. The platform's own pictures and files are not affected.

Back up the database, then:

```bash
composer update se7enxweb/synergy se7enxweb/site-bundle se7enxweb/tagsbundle se7enxweb/post-install se7enxweb/fieldtype-richtext se7enxweb/richtext-datatype-bundle se7enxweb/admin-ui se7enxweb/core-persistence se7enxweb/i18n --with-dependencies
php bin/console cache:clear
php bin/console ngsite:database:create-tables
yarn ibexa:build
```

The third command adds the table if it is missing, and enters the users that are enabled already. A table that exists stays as it is. This shows that the table is there:

```bash
php bin/console dbal:run-sql "SELECT COUNT(*) AS users FROM nguser_setting"
```

Then reload PHP (for example PHP-FPM).

- **Rich text that an earlier version already replaced with an empty document does not come back.** Look for it in older versions of the content item or in a backup.
- **A website that uses a 31st language** can need an SQL file for the tables of the tags. The [notes of TagsBundle 6.0.4](https://github.com/se7enxweb/TagsBundle/releases/tag/v6.0.4) say who needs it.
- **Composer sets up packages it does not find in `symfony.lock`.** It can change `config/bundles.php` then. Look at the change before you commit it.

If your project is older than v5.0.3.16, follow the notes of [v5.0.3.16](https://github.com/se7enxweb/exponential-platform-legacy/releases/tag/v5.0.3.16) first. They correct a security advisory.

### What changed

[[package table]]

- Fixed: The administration no longer shows an error on every page if the site has no content type for folders or images. The log names what is missing (`admin-ui`).
- Fixed: A search for a text with %, _ or a backslash finds it on SQLite too (`core-persistence`).
- Fixed: 49 texts of the administration in Italian, Polish and Chinese (Hong Kong) (`i18n`).
- Fixed: If a real folder is in the place of a link to the Exponential kernel, `bin/install-legacy-links` says which one and what to do. It never moves or removes the folder.
- Updated: After an update of packages, `post-install` moves the old container cache away, so that the console starts. It says so, and it removes nothing.
- Updated: `symfony.lock` has the entries of the packages that the template already contains, so an update does not set them up a second time.
- Updated: The welcome page spells Exponential right and names Ibexa, the Exponential Foundation and 7x.
- Added: The guides describe the update of an older project and the files in the default file storage, in English and German.

An update of the packages does not bring the files of the project. Take the files named above over from this release, or compare with yours.

### Known limits

- A site can have up to 62 content languages on this line.
- SQL Server and Oracle are in preparation. Do not use them for a site yet.

### Tested

- [[new projects]]
- [[existing projects]]
