<?php

declare(strict_types=1);

namespace App\Tests\DependencyInjection;

use App\DependencyInjection\DatabaseSettings;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;

use function array_replace_recursive;
use function count;
use function dirname;

/**
 * @covers \App\DependencyInjection\DatabaseSettings
 */
final class DatabaseSettingsTest extends TestCase
{
    public function testInstallationWithItsOwnDatabase(): void
    {
        $container = $this->load();

        self::assertSame(65, $container->getParameter('ngsite.fh_group.locations.site_info.id'));
        self::assertSame(442, $container->getParameter('ngsite.bold_group.locations.site_info.id'));
        self::assertSame(407, $container->getParameter('ngsite.default.locations.ng_component_hero.id'));

        $config = $this->merge($container, 'ibexa');
        self::assertSame(['fh_eng', 'bold_eng', 'bold_ger'], $config['siteaccess']['list']);
        self::assertSame('fh_eng', $config['siteaccess']['default_siteaccess']);
        self::assertSame(['bold_eng', 'bold_ger'], $config['siteaccess']['groups']['bold_group']);
        self::assertSame(['eng-GB'], $config['system']['fh_eng']['languages']);
        self::assertSame(385, $config['system']['fh_group']['content']['tree_root']['location_id']);
        self::assertSame(386, $config['system']['bold_group']['content']['tree_root']['location_id']);
        self::assertSame('var/site', $config['system']['default']['var_dir']);

        $sitemap = $this->merge($container, 'nova_ezseo');
        self::assertSame([385], $sitemap['system']['fh_group']['sitemap_includes']['subtrees']);
        self::assertSame([386], $sitemap['system']['bold_group']['sitemap_includes']['subtrees']);

        $count = count($container->getExtensionConfig('ibexa'));
        (new DatabaseSettings($this->getConfigDir()))->prependSites($container);
        self::assertCount($count, $container->getExtensionConfig('ibexa'));
    }

    public function testDatabaseOfExponentialGetsNoIdsLanguagesAndDirectories(): void
    {
        $container = $this->load(['shared_database' => ['exponential_root' => '/exponential']]);

        self::assertSame('media-o-site-info', $container->getParameter('ngsite.fh_group.locations.site_info.id'));
        self::assertSame('media-o-site-info-bold', $container->getParameter('ngsite.bold_group.locations.site_info.id'));
        self::assertSame('media-o-components-hero', $container->getParameter('ngsite.default.locations.ng_component_hero.id'));
        self::assertSame(
            ['shared_database' => ['exponential_root' => '/exponential']],
            $this->merge($container, 'ibexa'),
        );
        self::assertSame([], $container->getExtensionConfig('nova_ezseo'));
    }

    /**
     * @dataProvider provideSettingsOfTheProjectGoFirstCases
     *
     * @param array<string, mixed> $ibexa
     */
    public function testSettingsOfTheProjectGoFirst(array $ibexa): void
    {
        $container = $this->load(
            $ibexa + ['system' => ['fh_group' => ['content' => ['tree_root' => ['location_id' => 7]]]]],
            ['ngsite.fh_group.locations.site_info.id' => 8],
        );

        self::assertSame(8, $container->getParameter('ngsite.fh_group.locations.site_info.id'));
        self::assertSame(7, $this->merge($container, 'ibexa')['system']['fh_group']['content']['tree_root']['location_id']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function provideSettingsOfTheProjectGoFirstCases(): iterable
    {
        yield 'own database' => [[]];

        yield 'database of Exponential' => [['shared_database' => ['exponential_root' => '/exponential']]];
    }

    public function testSiteaccessesOfExponentialGetADesignAndALanguageSwitch(): void
    {
        $container = $this->load(['shared_database' => ['exponential_root' => '/exponential']]);
        $container->loadFromExtension('ibexa', [
            'siteaccess' => ['groups' => [
                // Named by the project
                'admin_group' => ['adminui'],
                'intranet_group' => ['intranet'],
                'bold_group' => ['agency'],
            ]],
        ]);
        // As the core package adds them
        $container->prependExtensionConfig('ibexa', [
            'siteaccess' => ['groups' => [
                'exponential' => ['site', 'shop', 'adminui', 'intranet', 'bold', 'bold_ger', 'agency'],
            ]],
            'system' => [
                'site' => ['languages' => ['eng-US']],
                'shop' => ['languages' => ['eng-US', 'ger-DE']],
                'bold' => ['languages' => ['eng-US']],
                'bold_ger' => ['languages' => ['ger-DE', 'eng-US']],
                'agency' => ['languages' => ['fre-FR']],
            ],
        ]);

        (new DatabaseSettings($this->getConfigDir()))->prependSites($container);

        $added = $container->getExtensionConfig('ibexa')[0];
        self::assertSame(
            [
                'frontend_group' => ['site', 'shop', 'bold', 'bold_ger', 'agency'],
                'fh_group' => ['site', 'shop'],
                'bold_group' => ['bold', 'bold_ger'],
            ],
            $added['siteaccess']['groups'],
        );
        self::assertSame(['site'], $added['system']['site']['translation_siteaccesses']);
        // Two siteaccesses with the same language are not a translation of each other
        self::assertSame(['shop'], $added['system']['shop']['translation_siteaccesses']);
        self::assertSame(['bold', 'bold_ger', 'agency'], $added['system']['bold']['translation_siteaccesses']);
        self::assertArrayNotHasKey('adminui', $added['system']);
        self::assertArrayNotHasKey('intranet', $added['system']);
    }

    /**
     * @param array<string, mixed> $ibexa settings of the project
     * @param array<string, mixed> $parameters
     */
    private function load(array $ibexa = [], array $parameters = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        foreach (['ibexa', 'nova_ezseo'] as $alias) {
            $container->registerExtension(new class($alias) extends Extension {
                public function __construct(private readonly string $alias) {}

                public function load(array $configs, ContainerBuilder $container): void {}

                public function getAlias(): string
                {
                    return $this->alias;
                }
            });
        }

        $container->loadFromExtension('ibexa', $ibexa);
        foreach ($parameters as $name => $value) {
            $container->setParameter($name, $value);
        }

        (new DatabaseSettings($this->getConfigDir()))->load($container);

        return $container;
    }

    private function getConfigDir(): string
    {
        return dirname(__DIR__, 2) . '/config/app/database';
    }

    /**
     * @return array<string, mixed>
     */
    private function merge(ContainerBuilder $container, string $extension): array
    {
        return $container->getParameterBag()->resolveValue(
            array_replace_recursive([], ...$container->getExtensionConfig($extension)),
        );
    }
}
