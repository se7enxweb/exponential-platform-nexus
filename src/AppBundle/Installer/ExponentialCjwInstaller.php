<?php

declare(strict_types=1);

namespace AppBundle\Installer;

use Doctrine\DBAL\Connection;
use EzSystems\DoctrineSchema\API\Builder\SchemaBuilder;
use EzSystems\PlatformInstallerBundle\Installer\CoreInstaller;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Provides the `exponential-cjw` install type.
 *
 * Extends the standard CoreInstaller with CJW-specific extras:
 *
 *  importSchema():
 *    On pdo_sqlite: creates ALL tables (eZ Platform + cjwnl_*) from
 *       src/AppBundle/Resources/database/sql/sqlite/schema.sql
 *       (auto-generated from schema/schema.sql by mysql_to_sqlite_cjw.py).
 *    This preserves composite primary keys (e.g. id+version on
 *    ezcontentobject_attribute) matching MySQL structure, allowing all
 *    content versions to be imported without UNIQUE constraint violations.
 *    On MySQL/MariaDB: from schema/schema.sql, the dump the other files are made from.
 *
 *  importData():
 *    On pdo_sqlite: seeds all tables from
 *       src/AppBundle/Resources/database/sql/sqlite/data.sql
 *       (auto-generated from data/content.sql by mysql_to_sqlite_cjw.py).
 *    On MySQL/MariaDB: seeds from data/content.sql (the dump the other files are made from).
 *    On PostgreSQL: from postgresql/schema.sql and postgresql/data.sql, which
 *       convert_postgresql_sql.py generates from schema/schema.sql and data/content.sql.
 *
 * SQL files are located relative to %kernel.project_dir%:
 *   src/AppBundle/Resources/database/sql/sqlite/schema.sql
 *   src/AppBundle/Resources/database/sql/sqlite/data.sql
 */
class ExponentialCjwInstaller extends CoreInstaller
{
    private const CJW_SQL_DIR = '/src/AppBundle/Resources/database/sql/sqlite/';

    /** @var string */
    private $projectDir;

    /** @var string */
    private $environment;

    /** @var EventDispatcherInterface */
    private $dispatcher;

    /** @var string[] */
    private $missingNames = [];

    public function __construct(Connection $db, SchemaBuilder $schemaBuilder, string $projectDir, string $environment, EventDispatcherInterface $dispatcher)
    {
        parent::__construct($db, $schemaBuilder);
        $this->projectDir = $projectDir;
        $this->environment = $environment;
        $this->dispatcher = $dispatcher;
    }

    /**
     * {@inheritdoc}
     *
     * On SQLite: creates ALL tables from sqlite/schema.sql (converted from MySQL),
     * preserving composite PKs so that all content versions import without conflicts.
     * On MySQL/MariaDB: delegates to the standard SchemaBuilder DDL.
     */
    public function importSchema(): void
    {
        $platform = $this->db->getDatabasePlatform()->getName();

        if ($platform === 'sqlite') {
            $schemaFile = $this->getCjwSqliteFile('schema.sql');
            $this->output->writeln(
                '<info>Creating all tables (eZ Platform + CJW) from <comment>' . $schemaFile . '</comment></info>'
            );
            $this->runQueriesFromFile($schemaFile);
        } elseif ($platform === 'postgresql') {
            // Generated from schema/schema.sql by convert_postgresql_sql.py
            parent::runQueriesFromFile($this->getCjwFile('postgresql/schema.sql'));
        } elseif ($platform === 'mysql') {
            // The MySQL/MariaDB dump the SQLite and PostgreSQL files are made from
            parent::runQueriesFromFile($this->getCjwFile('schema/schema.sql'));
        } else {
            parent::importSchema();
        }
    }

    /**
     * {@inheritdoc}
     *
     * On SQLite: loads CJW/Nexus demo content from sqlite/data.sql.
     * On MySQL/MariaDB: falls back to the standard cleandata.sql.
     */
    public function importData(): void
    {
        $platform = $this->db->getDatabasePlatform()->getName();

        if ($platform === 'sqlite') {
            $dataFile = $this->getCjwSqliteFile('data.sql');
            $this->runQueriesFromFile($dataFile);
        } elseif ($platform === 'postgresql') {
            parent::runQueriesFromFile($this->getCjwFile('postgresql/data.sql'));
        } elseif ($platform === 'mysql') {
            parent::runQueriesFromFile($this->getCjwFile('data/content.sql'));
        } else {
            parent::importData();
        }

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
     * Override the parent splitter to additionally convert MySQL-style escape
     * sequences (\\n, \\r) to real characters AFTER splitting on statement
     * boundaries.
     *
     * The conversion must happen post-split: the data.sql dump stores literal
     * two-character sequences "\n" / "\r" inside single-quoted SQL strings.
     * If we converted them before splitting, real newlines would appear inside
     * INSERT statements, potentially triggering the parent's `;$` end-of-line
     * splitter on any semicolons that happen to be followed by the new newline.
     * Post-split conversion is safe because each INSERT is already a complete,
     * fully-isolated statement.
     */
    protected function runQueriesFromFile($file)
    {
        $queries = array_filter(preg_split('(;\s*$)m', file_get_contents($file)));

        if (!$this->output->isQuiet()) {
            $this->output->writeln(
                sprintf(
                    '<info>Executing %d queries from <comment>%s</comment> on database <comment>%s</comment></info>',
                    count($queries),
                    $file,
                    $this->db->getDatabase()
                )
            );
        }

        foreach ($queries as $query) {
            // Convert MySQL dump escape sequences to real characters so that
            // XML values (e.g. ezimage data_text) are stored as valid XML.
            $query = str_replace(['\\n', '\\r'], ["\n", "\r"], $query);
            $this->db->exec($query);
        }
    }

    /**
     * Return the absolute path to a file under src/AppBundle/Resources/database/sql/.
     *
     * @throws \RuntimeException if the file is not readable
     */
    private function getCjwFile(string $relativePath): string
    {
        $path = $this->projectDir . '/src/AppBundle/Resources/database/sql/' . $relativePath;
        if (!is_readable($path)) {
            throw new \RuntimeException(sprintf('CJW SQL file not found or not readable: %s', $path));
        }

        return realpath($path);
    }

    /**
     * Return the absolute path to a file inside the sqlite/ SQL directory.
     *
     * @throws \RuntimeException if the file is not readable
     */
    private function getCjwSqliteFile(string $filename): string
    {
        $path = $this->projectDir . self::CJW_SQL_DIR . $filename;

        if (!is_readable($path)) {
            throw new \RuntimeException(
                sprintf(
                    'CJW SQLite file not found or not readable: %s' . PHP_EOL .
                    'Run mysql_to_sqlite_cjw.py to generate it.',
                    $path
                )
            );
        }

        return realpath($path);
    }
}
