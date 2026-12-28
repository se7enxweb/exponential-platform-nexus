<?php

declare(strict_types=1);

namespace App\Tests\Config;

use App\Config\RemoteIdConfigResolver;
use Ibexa\Contracts\Core\Persistence\Content\ContentInfo;
use Ibexa\Contracts\Core\Persistence\Content\Handler as ContentHandler;
use Ibexa\Contracts\Core\Persistence\Content\Location;
use Ibexa\Contracts\Core\Persistence\Content\Location\Handler as LocationHandler;
use Ibexa\Contracts\Core\Persistence\Handler as PersistenceHandler;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Core\Base\Exceptions\NotFoundException;
use Ibexa\Core\MVC\Exception\ParameterNotFoundException;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;

/**
 * @covers \App\Config\RemoteIdConfigResolver
 */
final class RemoteIdConfigResolverTest extends TestCase
{
    private const TREE_ROOT = 'content.tree_root.location_id';

    private LoggerInterface&MockObject $logger;

    private bool $isDatabaseUsed = false;

    protected function setUp(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    public function testLocationIdsAreKeptWithoutTheDatabase(): void
    {
        $components = ['ng_component_hero' => 407, 'ng_component_quote' => '445'];
        $resolver = $this->createResolver([
            self::TREE_ROOT => 385,
            'locations.tree_root.id' => 'home',
            'ibexa_component.parent_locations' => $components,
            'sitemap_includes' => ['locations' => [], 'subtrees' => [385]],
        ]);

        self::assertSame(385, $resolver->getParameter(self::TREE_ROOT));
        self::assertSame(
            ['ng_component_hero' => 407, 'ng_component_quote' => 445],
            $resolver->getParameter('ibexa_component.parent_locations', 'netgen_layouts'),
        );
        self::assertSame(
            ['locations' => [], 'subtrees' => [385]],
            $resolver->getParameter('sitemap_includes', 'nova_ezseo'),
        );
        self::assertFalse($this->isDatabaseUsed);
    }

    public function testRemoteIds(): void
    {
        $this->logger->expects(self::never())->method('warning');
        $resolver = $this->createResolver([
            // The default of the platform: nobody has configured one
            self::TREE_ROOT => 2,
            'locations.tree_root.id' => 'home',
            'ibexa_component.parent_locations' => ['ng_component_hero' => 'heroes'],
            'sitemap_includes' => ['subtrees' => []],
        ]);

        self::assertSame(59, $resolver->getParameter(self::TREE_ROOT, null, 'bold'));
        self::assertSame(
            ['ng_component_hero' => 75],
            $resolver->getParameter('ibexa_component.parent_locations', 'netgen_layouts'),
        );
        self::assertSame(['subtrees' => [59]], $resolver->getParameter('sitemap_includes', 'nova_ezseo'));
    }

    public function testMissingLocationsAreLeftOutAndReportedOnce(): void
    {
        $this->logger->expects(self::exactly(2))->method('warning')->with(self::stringContains('remote ID "missing-'));
        $resolver = $this->createResolver([
            self::TREE_ROOT => 2,
            'locations.tree_root.id' => 'missing-root',
            'ibexa_component.parent_locations' => ['ng_component_hero' => 'heroes', 'ng_component_quote' => 'missing-quotes'],
        ]);

        self::assertSame(2, $resolver->getParameter(self::TREE_ROOT));
        self::assertSame(2, $resolver->getParameter(self::TREE_ROOT));
        self::assertSame(
            ['ng_component_hero' => 75],
            $resolver->getParameter('ibexa_component.parent_locations', 'netgen_layouts'),
        );
    }

    public function testTreeRootWithoutARemoteId(): void
    {
        self::assertSame(2, $this->createResolver([self::TREE_ROOT => 2])->getParameter(self::TREE_ROOT));
    }

    public function testOtherParametersAreLeftToTheNextResolver(): void
    {
        $resolver = $this->createResolver(['languages' => ['eng-GB']]);

        self::assertFalse($resolver->hasParameter(self::TREE_ROOT));

        $this->expectException(ParameterNotFoundException::class);
        $resolver->getParameter('languages');
    }

    /**
     * @param array<string, mixed> $parameters what the other resolvers of the chain know
     */
    private function createResolver(array $parameters): RemoteIdConfigResolver
    {
        $resolver = null;
        $chain = $this->createMock(ConfigResolverInterface::class);
        $chain->method('getParameter')->willReturnCallback(
            static function (string $name, ?string $namespace, ?string $scope) use ($parameters, &$resolver): mixed {
                try {
                    return $resolver->getParameter($name, $namespace, $scope);
                } catch (ParameterNotFoundException) {
                    return $parameters[$name] ?? throw new ParameterNotFoundException($name, $namespace ?? '');
                }
            },
        );

        return $resolver = new RemoteIdConfigResolver(
            new ServiceLocator([
                'config_resolver' => static fn (): ConfigResolverInterface => $chain,
                'persistence_handler' => fn (): PersistenceHandler => $this->createPersistence(),
            ]),
            $this->logger,
        );
    }

    /**
     * There is a location with the remote ID "home", and content with the remote ID "heroes".
     */
    private function createPersistence(): PersistenceHandler
    {
        $this->isDatabaseUsed = true;

        $locationHandler = $this->createMock(LocationHandler::class);
        $locationHandler->method('loadByRemoteId')->willReturnCallback(
            static fn (string $id): Location => $id === 'home' ? new Location(['id' => 59]) : throw new NotFoundException('Location', $id),
        );
        $contentHandler = $this->createMock(ContentHandler::class);
        $contentHandler->method('loadContentInfoByRemoteId')->willReturnCallback(
            static fn (string $id): ContentInfo => $id === 'heroes' ? new ContentInfo(['mainLocationId' => 75]) : throw new NotFoundException('Content', $id),
        );
        $persistence = $this->createMock(PersistenceHandler::class);
        $persistence->method('locationHandler')->willReturn($locationHandler);
        $persistence->method('contentHandler')->willReturn($contentHandler);

        return $persistence;
    }
}
