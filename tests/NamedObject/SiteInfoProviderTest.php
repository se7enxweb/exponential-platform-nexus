<?php

declare(strict_types=1);

namespace App\Tests\NamedObject;

use App\NamedObject\SiteInfoProvider;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Core\Base\Exceptions\NotFoundException;
use Netgen\Bundle\IbexaSiteApiBundle\NamedObject\Provider;
use Netgen\IbexaSiteApi\API\LoadService;
use Netgen\IbexaSiteApi\API\Values\Content;
use Netgen\IbexaSiteApi\API\Values\Location;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

/**
 * @covers \App\NamedObject\SiteInfoProvider
 */
final class SiteInfoProviderTest extends TestCase
{
    private Location $homepage;

    private LoadService&MockObject $loadService;

    private LoggerInterface&MockObject $logger;

    protected function setUp(): void
    {
        $this->homepage = $this->createMock(Location::class);
        $this->loadService = $this->createMock(LoadService::class);
        $this->logger = $this->createMock(LoggerInterface::class);
    }

    public function testLocationThatIsConfigured(): void
    {
        $siteInfo = $this->createMock(Location::class);
        $this->loadService->expects(self::never())->method('loadContentByRemoteId');
        $this->logger->expects(self::never())->method('error');

        self::assertSame($siteInfo, $this->createProvider(65, $siteInfo)->getLocation('site_info'));
    }

    public function testRemoteIdOfTheContent(): void
    {
        $siteInfo = $this->createMock(Location::class);
        $content = $this->createMock(Content::class);
        $content->method('__get')->willReturnMap([['mainLocation', $siteInfo]]);
        $this->loadService->expects(self::once())->method('loadContentByRemoteId')->with('site-info')->willReturn($content);
        $this->logger->expects(self::never())->method('error');

        $provider = $this->createProvider('site-info');

        self::assertSame($siteInfo, $provider->getLocation('site_info'));
        self::assertSame($siteInfo, $provider->getLocation('site_info'));
    }

    /**
     * @dataProvider provideMissingSiteInfoIsReportedOnceCases
     */
    public function testMissingSiteInfoIsReportedOnce(int|string|null $id): void
    {
        $this->loadService->method('loadContentByRemoteId')->willThrowException(new NotFoundException('Content', $id));
        $this->logger->expects(self::once())->method('error')->with(self::stringContains('site info "' . $id . '"'));

        $provider = $this->createProvider($id);

        self::assertSame($this->homepage, $provider->getLocation('site_info'));
        self::assertSame($this->homepage, $provider->getLocation('site_info'));
    }

    /**
     * @return iterable<string, array{int|string|null}>
     */
    public static function provideMissingSiteInfoIsReportedOnceCases(): iterable
    {
        yield 'location ID' => [65];

        yield 'remote ID' => ['site-info'];

        yield 'nothing configured' => [null];
    }

    public function testOtherObjectsAreThoseOfTheDecoratedProvider(): void
    {
        self::assertSame($this->homepage, $this->createProvider(65)->getLocation('homepage'));
    }

    private function createProvider(int|string|null $id, ?Location $siteInfo = null): SiteInfoProvider
    {
        $inner = $this->createMock(Provider::class);
        $inner->method('getLocation')->willReturnCallback(
            fn (string $name): Location => match ($name) {
                'homepage' => $this->homepage,
                default => $siteInfo ?? throw new NotFoundException('Location', $id),
            },
        );
        $configResolver = $this->createMock(ConfigResolverInterface::class);
        $configResolver->method('getParameter')->with('locations.site_info.id', 'ngsite')->willReturn($id);

        return new SiteInfoProvider($inner, $this->loadService, $configResolver, $this->logger);
    }
}
