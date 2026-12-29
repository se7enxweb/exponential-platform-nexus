<?php

declare(strict_types=1);

namespace App\Tests\EventListener;

use App\EventListener\LayoutsMigrationsFilter;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Yaml\Yaml;

use function array_filter;
use function array_values;
use function dirname;
use function preg_match;

#[CoversClass(LayoutsMigrationsFilter::class)]
final class LayoutsMigrationsFilterTest extends TestCase
{
    private const string LAYOUTS = 'vendor/se7enxweb/layouts-core/migrations/doctrine.yaml';

    /**
     * @param array<string, string> $input
     * @param list<string> $expected
     */
    #[DataProvider('provideCommands')]
    public function testTablesVisibleForCommand(?string $command, array $input, array $expected): void
    {
        $filter = new LayoutsMigrationsFilter();
        if ($command !== null) {
            $filter->onConsoleCommand(new ConsoleCommandEvent(new Command($command), new ArrayInput($input), new NullOutput()));
        }

        // Doctrine shows a table if every filter accepts it
        $settings = Yaml::parseFile(dirname(__DIR__, 2) . '/config/packages/doctrine.yaml');
        $expression = $settings['doctrine']['dbal']['schema_filter'];
        $visible = array_filter(
            ['ibexa_content', 'nglayouts_layout', 'nglayouts_migration_versions', 'nglayouts_migration_versions_old'],
            static fn (string $table): bool => preg_match($expression, $table) === 1 && $filter($table),
        );

        self::assertSame($expected, array_values($visible));
    }

    /**
     * @return iterable<string, array{?string, array<string, string>, list<string>}>
     */
    public static function provideCommands(): iterable
    {
        yield 'web request' => [null, [], ['ibexa_content']];
        yield 'migrations of the layouts' => [
            'doctrine:migrations:migrate',
            ['--configuration' => self::LAYOUTS],
            ['ibexa_content', 'nglayouts_migration_versions'],
        ];
        yield 'migrations of the project' => ['doctrine:migrations:diff', [], ['ibexa_content']];
        yield 'update of the schema' => ['doctrine:schema:update', [], ['ibexa_content']];
    }
}
