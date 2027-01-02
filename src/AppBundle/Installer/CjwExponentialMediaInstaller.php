<?php

declare(strict_types=1);

namespace AppBundle\Installer;

use Netgen\Bundle\SiteInstallerBundle\Installer\NetgenSiteInstaller;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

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

    /** SHA-256 of the addresses in the contact texts of the demo, one of them also as a mail link. */
    private const CONTACT_ADDRESSES = [
        '892d3198d2565bb59a1a2ba0fa95d4d6903bcb09b31bf0f9e39a43e018f17a95',
        '9625c67eb0d4775ef3649872f6ee4a6a5118dbb8e4d21845bee0c82164dda21c',
        'cbe128ed2d89111d2ed2cf3e80851f5c1c0c22633daf29063ecd05ac4f61e37a',
    ];

    private string $projectDir = '';

    private string $environment = 'dev';

    private EventDispatcherInterface $dispatcher;

    /** @var string[] */
    private array $missingNames = [];

    public function setProjectDir(string $projectDir): void
    {
        $this->projectDir = rtrim($projectDir, '/');
    }

    public function setEnvironment(string $environment): void
    {
        $this->environment = $environment;
    }

    public function setDispatcher(EventDispatcherInterface $dispatcher): void
    {
        $this->dispatcher = $dispatcher;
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
            $this->updateTablesToInstalledKernel();

            return;
        }

        $this->importDataFile($file, 'ezcontentobject');
        $this->updateTablesToInstalledKernel();
    }

    /**
     * Brings the tables of the demo to the version of the installed legacy kernel, with the kernel's own upgrade command.
     *
     * The command compares the database with the schema of the kernel, adds what is missing, looks again after every
     * step and does nothing when nothing is missing. So it also fits a second run and a demo that has the tables already.
     */
    private function updateTablesToInstalledKernel(): void
    {
        $script = 'bin/php/upgradedatabase.php';
        if (!is_file($this->projectDir . '/ezpublish_legacy/' . $script)) {
            $this->output->writeln('<comment>The installed legacy kernel has no ' . $script . ', the tables stay as the demo has them</comment>');

            return;
        }

        $this->output->writeln('<info>Updating the tables to the installed legacy kernel with <comment>' . $script . '</comment></info>');
        // the database is new: there is nothing to save first, and the other stages of an upgrade do not concern it
        $process = new Process([
            (new PhpExecutableFinder())->find(false) ?: 'php', '-d', 'memory_limit=-1', $this->projectDir . '/bin/console', 'ezpublish:legacy:script',
            '--env=' . $this->environment, $script, '--apply', '--force-order', '--no-caption', '--force-no-caption', '--format=json',
        ], $this->projectDir, null, null, 3600.0);
        $process->run();

        $output = $process->getOutput();
        $report = json_decode((string) substr($output, (int) strpos($output, '{')), true);
        $summary = is_array($report) ? ($report['summary'] ?? []) : [];
        $open = ($summary['pending'] ?? 1) + ($summary['failed'] ?? 1) + ($summary['unknown'] ?? 1);
        if (!$process->isSuccessful() || $open > 0) {
            $messages = is_array($report) ? array_merge($report['errors'] ?? [], $report['warnings'] ?? []) : [trim($output . "\n" . $process->getErrorOutput())];
            throw new \RuntimeException(sprintf(
                "The tables could not be updated to the installed legacy kernel (%s ended with %d):\n%s",
                $script,
                $process->getExitCode(),
                implode("\n", $messages)
            ));
        }

        $this->missingNames = $this->missingInTables();
        $this->output->writeln(sprintf('<info>%d steps applied</info>', $summary['applied'] ?? 0));
    }

    public function importBinaries(): void
    {
        parent::importBinaries();

        // After this the command still builds the search index. The warning comes at its very end, where it is seen.
        if ($this->missingNames !== []) {
            $this->dispatcher->addListener(ConsoleEvents::TERMINATE, function (): void {
                $this->output->writeln(array_merge(
                    ['', '<comment>WARNING: these names of the legacy kernel\'s schema are still missing in the database, so parts of the administration may not work:</comment>'],
                    array_map(static function (string $name): string { return '  ' . $name; }, $this->missingNames),
                    ['<comment>The installation itself is complete. Please report this to https://github.com/se7enxweb/exponential/issues</comment>']
                ), OutputInterface::VERBOSITY_QUIET);
            }, -1024);
        }
    }

    /**
     * The tables and columns of the kernel's schema (share/db_schema.dba) that the database does not have.
     *
     * @return string[]
     */
    private function missingInTables(): array
    {
        $schema = [];
        include $this->projectDir . '/ezpublish_legacy/share/db_schema.dba';
        unset($schema['_info']);

        $missing = [];
        $manager = $this->db->getSchemaManager();
        $tables = array_map('strtolower', $manager->listTableNames());
        foreach ($schema as $table => $definition) {
            if (!in_array($table, $tables, true)) {
                $missing[] = 'table ' . $table;
                continue;
            }

            $columns = [];
            foreach ($manager->listTableColumns($table) as $column) {
                $columns[] = strtolower($column->getName());
            }

            foreach (array_diff(array_keys($definition['fields']), $columns) as $column) {
                $missing[] = 'column ' . $table . '.' . $column;
            }
        }

        return $missing;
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

        $this->replaceContactAddresses();
    }

    private function replaceContactAddresses(): void
    {
        $texts = $this->db->executeQuery(
            "SELECT id, version, language_code, data_text FROM ezcontentobject_attribute
             WHERE data_type_string = 'ezxmltext' AND data_text LIKE '%@%'"
        )->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($texts as $text) {
            $new = $this->withExampleContact((string) $text['data_text']);
            if ($new !== $text['data_text']) {
                $this->db->update(
                    'ezcontentobject_attribute',
                    ['data_text' => $new],
                    ['id' => $text['id'], 'version' => $text['version'], 'language_code' => $text['language_code']]
                );
            }
        }

        // the table of links keeps a checksum of each link
        $links = $this->db->executeQuery("SELECT id, url FROM ezurl WHERE url LIKE 'mailto:%'")->fetchAll(\PDO::FETCH_ASSOC);
        foreach ($links as $link) {
            $new = $this->withExampleContact((string) $link['url']);
            if ($new !== $link['url']) {
                $this->db->update('ezurl', ['url' => $new, 'original_url_md5' => md5($new)], ['id' => $link['id']]);
            }
        }
    }

    private function withExampleContact(string $text): string
    {
        return (string) preg_replace_callback(
            '/[A-Za-z0-9._+-]+@(?:[A-Za-z0-9-]+\.)+[A-Za-z]{2,}/',
            static function (array $match): string {
                return in_array(hash('sha256', $match[0]), self::CONTACT_ADDRESSES, true) ? 'you@example.com' : $match[0];
            },
            $text
        );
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
