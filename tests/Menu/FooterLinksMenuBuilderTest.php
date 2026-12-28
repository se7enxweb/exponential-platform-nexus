<?php

declare(strict_types=1);

namespace App\Tests\Menu;

use App\Menu\FooterLinksMenuBuilder;
use Ibexa\Contracts\Core\Repository\URLAliasService;
use Ibexa\Contracts\Core\Repository\Values\Content\URLAlias;
use Ibexa\Core\Base\Exceptions\NotFoundException;
use Ibexa\Core\FieldType\Url\Value as UrlValue;
use Knp\Menu\FactoryInterface;
use Knp\Menu\ItemInterface;
use Knp\Menu\MenuFactory;
use Netgen\IbexaSiteApi\API\LoadService;
use Netgen\IbexaSiteApi\API\Values\Content;
use Netgen\IbexaSiteApi\API\Values\ContentInfo;
use Netgen\IbexaSiteApi\API\Values\Field;
use Netgen\IbexaSiteApi\API\Values\Location;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Matcher\UrlMatcher;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

use function array_keys;
use function array_map;
use function array_values;

final class FooterLinksMenuBuilderTest extends TestCase
{
    /**
     * @dataProvider provideOnlyLinksWithAPageAreShownCases
     */
    public function testOnlyLinksWithAPageAreShown(string $requestMethod): void
    {
        $context = new RequestContext('', $requestMethod);

        $menu = $this->createMenu(
            $this->createFolder([
                '/user/register',
                '/shop/basket',
                '/content/edit',
                '/recipes?page=2',
                '/content/view/tagcloud',
                'https://example.com/shop/basket',
                'mailto:info@example.com',
                '#top',
                '/',
                '',
            ]),
            $context,
        );

        self::assertSame(
            ['/user/register', '/recipes?page=2', 'https://example.com/shop/basket', 'mailto:info@example.com', '#top', '/', ''],
            array_map(static fn (ItemInterface $item): string => (string) $item->getUri(), array_values($menu->getChildren())),
        );
        self::assertSame(65, $menu->getAttribute('location-id'));
        self::assertSame($requestMethod, $context->getMethod());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideOnlyLinksWithAPageAreShownCases(): iterable
    {
        yield 'page' => ['GET'];
        yield 'sent form' => ['POST'];
    }

    public function testOtherContentInTheFolderIsLeftOut(): void
    {
        $menu = $this->createMenu($this->createFolder(['/user/register'], 'ng_article'), new RequestContext());

        self::assertCount(0, $menu);
    }

    public function testHiddenFolderGivesNoLinks(): void
    {
        $menu = $this->createMenu($this->createFolder(['/user/register'], 'ng_menu_item', false), new RequestContext());

        self::assertCount(0, $menu);
    }

    public function testSiteWithoutTheFolderHasNoLinks(): void
    {
        self::assertCount(0, $this->createMenu(null, new RequestContext()));
    }

    private function createMenu(?Location $folder, RequestContext $context): ItemInterface
    {
        $loadService = $this->createMock(LoadService::class);
        if ($folder === null) {
            $loadService->method('loadContentByRemoteId')->willThrowException(new NotFoundException('Content', 'links'));
        } else {
            $content = $this->createMock(Content::class);
            $content->method('__get')->with('mainLocation')->willReturn($folder);
            $loadService->method('loadContentByRemoteId')->with('links')->willReturn($content);
        }

        $routes = new RouteCollection();
        $routes->add('register', new Route('/user/register'));
        $routes->add('edit', new Route('/content/edit', [], [], [], '', [], ['POST']));

        $urlAliasService = $this->createMock(URLAliasService::class);
        $urlAliasService->method('lookup')->willReturnCallback(
            static fn (string $path): URLAlias => $path === 'recipes' ?
                new URLAlias() :
                throw new NotFoundException('URLAlias', $path),
        );

        $menuFactory = new MenuFactory();
        $factory = $this->createMock(FactoryInterface::class);
        $factory->method('createItem')->willReturnCallback(
            static function (string $name, array $options = []) use ($menuFactory): ItemInterface {
                if ($options === []) {
                    return $menuFactory->createItem($name);
                }

                self::assertSame(['ibexa_location', 'index', 'menu_name'], array_keys($options));

                return $menuFactory->createItem(
                    (string) $options['index'],
                    ['uri' => $options['ibexa_location']->content->getField('item_url')->value->link],
                );
            },
        );

        $builder = new FooterLinksMenuBuilder(
            $factory,
            $loadService,
            new UrlMatcher($routes, $context),
            $urlAliasService,
            'links',
        );

        return $builder->createMenu();
    }

    /**
     * @param string[] $urls
     */
    private function createFolder(array $urls, string $contentType = 'ng_menu_item', bool $isVisible = true): Location
    {
        $folder = $this->createMock(Location::class);
        $folder->method('__get')->willReturnMap([['id', 65], ['isVisible', $isVisible]]);
        $folder->method('getChildren')->willReturn(
            array_map(fn (string $url): Location => $this->createLink($url, $contentType), $urls),
        );

        return $folder;
    }

    private function createLink(string $url, string $contentType): Location
    {
        $field = $this->createMock(Field::class);
        $field->method('__get')->with('value')->willReturn(new UrlValue($url));

        $content = $this->createMock(Content::class);
        $content->method('getField')->with('item_url')->willReturn($field);

        $contentInfo = $this->createMock(ContentInfo::class);
        $contentInfo->method('__get')->with('contentTypeIdentifier')->willReturn($contentType);

        $link = $this->createMock(Location::class);
        $link->method('__get')->willReturnMap([['content', $content], ['contentInfo', $contentInfo]]);

        return $link;
    }
}
