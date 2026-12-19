<?php

declare(strict_types=1);

namespace AppBundle\Installer;

use Netgen\Bundle\SiteInstallerBundle\Installer\NetgenSiteInstaller;

/**
 * The cjw-exponential-media install type on every database the 2.5 line supports.
 *
 * MySQL and MariaDB install from the dumps of se7enxweb/cjw-exponential-media-site-data, as
 * NetgenSiteInstaller does. SQLite and PostgreSQL install from data/<platform>/schema.sql and
 * data/<platform>/data.sql, which data/convert_cjw_media_sql.py generates from those dumps.
 */
class CjwExponentialMediaInstaller extends NetgenSiteInstaller
{
    private string $projectDir = '';

    public function setProjectDir(string $projectDir): void
    {
        $this->projectDir = rtrim($projectDir, '/');
    }

    public function importSchema(): void
    {
        $file = $this->platformFile('schema.sql');
        if ($file === null) {
            parent::importSchema();

            return;
        }

        $this->importSchemaFile($file, 'ezcontentobject');
    }

    public function importData(): void
    {
        $file = $this->platformFile('data.sql');
        if ($file === null) {
            parent::importData();

            return;
        }

        $this->importDataFile($file, 'ezcontentobject');
    }

    /**
     * The generated file for the database platform in use, or null on MySQL and MariaDB.
     */
    private function platformFile(string $name): ?string
    {
        $platform = $this->db->getDatabasePlatform()->getName();
        if ($platform === 'mysql') {
            return null;
        }

        $file = $this->projectDir . '/data/' . $platform . '/' . $name;
        if (!is_readable($file)) {
            throw new \RuntimeException(sprintf(
                'The cjw-exponential-media install type has no %s for the %s platform: %s does not exist.',
                $name,
                $platform,
                $file
            ));
        }

        return $file;
    }
}
