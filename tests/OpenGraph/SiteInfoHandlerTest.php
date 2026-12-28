<?php

declare(strict_types=1);

namespace App\Tests\OpenGraph;

use App\OpenGraph\SiteInfoHandler;
use Netgen\Bundle\IbexaSiteApiBundle\NamedObject\Provider;
use Netgen\Bundle\OpenGraphBundle\Handler\HandlerInterface;
use Netgen\Bundle\OpenGraphBundle\MetaTag\Item;
use Netgen\IbexaSiteApi\API\Values\Content;
use Netgen\IbexaSiteApi\API\Values\Field;
use Netgen\IbexaSiteApi\API\Values\Location;
use PHPUnit\Framework\TestCase;

/**
 * @covers \App\OpenGraph\SiteInfoHandler
 */
final class SiteInfoHandlerTest extends TestCase
{
    /**
     * @dataProvider provideTagIsLeftOutWithoutAValueCases
     *
     * @param mixed[] $params
     */
    public function testTagIsLeftOutWithoutAValue(bool $hasField, bool $isEmpty, array $params, bool $hasTag): void
    {
        $field = $this->createMock(Field::class);
        $field->method('isEmpty')->willReturn($isEmpty);
        $content = $this->createMock(Content::class);
        $content->method('hasField')->with('site_opengraph_image')->willReturn($hasField);
        $content->method('getField')->with('site_opengraph_image')->willReturn($field);
        $location = $this->createMock(Location::class);
        $location->method('__get')->willReturnMap([['content', $content]]);
        $provider = $this->createMock(Provider::class);
        $provider->method('getLocation')->with('site_info')->willReturn($location);

        $tags = [new Item('og:image', '/image.png')];
        $inner = $this->createMock(HandlerInterface::class);
        $inner->method('getMetaTags')->with('og:image', $params)->willReturn($tags);

        self::assertSame(
            $hasTag ? $tags : [],
            (new SiteInfoHandler($inner, $provider, 'site_opengraph_image'))->getMetaTags('og:image', $params),
        );
    }

    /**
     * @return iterable<string, array{bool, bool, mixed[], bool}>
     */
    public static function provideTagIsLeftOutWithoutAValueCases(): iterable
    {
        yield 'value' => [true, false, [], true];

        yield 'empty field' => [true, true, [], false];

        yield 'no site info' => [false, true, [], false];

        yield 'value to use without the field' => [false, true, ['/default.png'], true];
    }
}
