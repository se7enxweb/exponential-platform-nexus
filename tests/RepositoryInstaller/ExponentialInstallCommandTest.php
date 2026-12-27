<?php

declare(strict_types=1);

namespace App\Tests\RepositoryInstaller;

use App\RepositoryInstaller\Command\ExponentialInstallCommand;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Ibexa\Bundle\Core\ApiLoader\RepositoryConfigurationProvider;
use Ibexa\Bundle\RepositoryInstaller\Adoption\DatabaseContentInspector;
use Ibexa\Bundle\RepositoryInstaller\Installer\Installer;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class ExponentialInstallCommandTest extends TestCase
{
    private Connection $connection;

    protected function setUp(): void
    {
        if (!\method_exists(DatabaseContentInspector::class, 'hasExponentialContent')) {
            self::markTestSkipped('The installed core package cannot tell a database of Exponential.');
        }

        $this->connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
    }

    /**
     * @dataProvider provideDatabases
     */
    public function testInstallsUnlessTheContentBelongsToExponential(
        ?string $release,
        array $options,
        int $expectedExitCode,
        bool $isInstalled
    ): void {
        if ($release !== null) {
            // Exponential has columns without a type on SQLite, which Doctrine cannot read
            $this->connection->executeStatement('CREATE TABLE ezcontentobject (id INTEGER, untyped)');
            $this->connection->executeStatement('INSERT INTO ezcontentobject (id) VALUES (1)');
            $this->connection->executeStatement('CREATE TABLE ezsite_data (name TEXT, value TEXT)');
            $this->connection->insert('ezsite_data', ['name' => $release, 'value' => '6.0.15']);
        }

        $installer = new class() implements Installer {
            public array $calls = [];

            public function setOutput(OutputInterface $output): void {}

            public function createConfiguration(): void {}

            public function importSchema(): void
            {
                $this->calls[] = 'schema';
            }

            public function importData(): void
            {
                $this->calls[] = 'data';
            }

            public function importBinaries(): void
            {
                $this->calls[] = 'binaries';
            }
        };

        $command = new ExponentialInstallCommand(
            $this->connection,
            ['exponential-media' => $installer],
            $this->createMock(CacheItemPoolInterface::class),
            'test',
            $this->createMock(RepositoryConfigurationProvider::class),
            new DatabaseContentInspector($this->connection),
        );
        // Added by the console application of the platform
        $command->addOption('siteaccess', null, InputOption::VALUE_OPTIONAL);

        $tester = new CommandTester($command);
        $exitCode = $tester->execute(
            ['type' => 'exponential-media', '--skip-indexing' => true] + $options,
            ['interactive' => false],
        );

        self::assertSame($expectedExitCode, $exitCode);
        self::assertSame($isInstalled ? ['schema', 'data', 'binaries'] : [], $installer->calls);
        if ($expectedExitCode === ExponentialInstallCommand::EXIT_DATABASE_HAS_CONTENT) {
            self::assertStringContainsString('exponential:database:adopt', $tester->getDisplay());
        }
    }

    public static function provideDatabases(): iterable
    {
        yield 'empty' => [null, [], 0, true];
        yield 'platform, as before' => ['ibexa-release', [], 0, true];
        yield 'Exponential' => ['ezpublish-version', [], ExponentialInstallCommand::EXIT_DATABASE_HAS_CONTENT, false];
        yield 'Exponential, to be deleted' => ['ezpublish-version', ['--delete-existing-content' => true], 0, true];
    }
}
