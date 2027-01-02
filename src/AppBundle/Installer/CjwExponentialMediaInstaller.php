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
    /**
     * SHA-256 of the preset addresses in the demo content of the package: the recipient, copy and blind
     * copy fields of its two forms, and one demo account. Only these values are replaced.
     */
    private const PRESET_FORM_ADDRESSES = [
        '9040057826a1b3efdb5f46e015fb599af9387434231e8b518a61b9e81f1217b0',
        'ecffeb93c4f8f76f65bc5cefba992e4af53c5c0a90f9ee37e813559ce2413637',
        '1868f8b347024ee07ac276b6218c9d009915fa84adad8763f36602347a98457d',
        '1e68f2b8d4170758a9f9cf6df24b222a505252c862444a83fb7cb60101c5f41f',
        '892d3198d2565bb59a1a2ba0fa95d4d6903bcb09b31bf0f9e39a43e018f17a95',
    ];
    private const PRESET_ACCOUNT_ADDRESS = '858c22da0a9e42ba1916c2df0b9d9c473111b7e163afd574a9ad3b8c4598d91d';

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
            $this->replacePresetAddresses();

            return;
        }

        $this->importDataFile($file, 'ezcontentobject');
    }

    /**
     * The demo forms name nobody but you@example.com, as in data/<platform>/data.sql. Nothing is left to do
     * with a release of the package that has neutral addresses itself.
     */
    private function replacePresetAddresses(): void
    {
        $fields = $this->db->executeQuery(
            "SELECT id, version, language_code, data_type_string, data_text FROM ezcontentobject_attribute
             WHERE contentobject_id IN (196, 1390) AND data_type_string IN ('ezemail', 'ezstring')"
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($fields as $field) {
            if (!in_array(hash('sha256', (string) $field['data_text']), self::PRESET_FORM_ADDRESSES, true)) {
                continue;
            }

            // the recipient is an e-mail field, copy and blind copy are text lines
            $address = $field['data_type_string'] === 'ezemail' ? 'you@example.com' : '';
            $this->db->update(
                'ezcontentobject_attribute',
                ['data_text' => $address, 'sort_key_string' => $address],
                ['id' => $field['id'], 'version' => $field['version'], 'language_code' => $field['language_code']]
            );
        }

        $accounts = $this->db->executeQuery('SELECT contentobject_id, email FROM ezuser')->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($accounts as $account) {
            if (hash('sha256', (string) $account['email']) === self::PRESET_ACCOUNT_ADDRESS) {
                $this->db->update('ezuser', ['email' => 'anonymous@example.com'], ['contentobject_id' => $account['contentobject_id']]);
            }
        }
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
