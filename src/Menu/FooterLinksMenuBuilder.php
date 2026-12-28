<?php

declare(strict_types=1);

namespace App\Menu;

use Ibexa\Contracts\Core\Repository\Exceptions\InvalidArgumentException;
use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\Repository\Exceptions\UnauthorizedException;
use Ibexa\Contracts\Core\Repository\URLAliasService;
use Ibexa\Core\FieldType\Url\Value as UrlValue;
use Knp\Menu\FactoryInterface;
use Knp\Menu\ItemInterface;
use Netgen\IbexaSiteApi\API\LoadService;
use Netgen\IbexaSiteApi\API\Values\Location;
use Symfony\Component\Routing\Exception\MethodNotAllowedException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\Matcher\UrlMatcherInterface;

use function in_array;
use function parse_url;
use function preg_match;
use function trim;

use const PHP_URL_PATH;

/**
 * Builds the second line of links in the footer: sign in, sign up and the like.
 *
 * Exponential reads them from the menu items in one folder, which editors maintain there. The folder also lists views
 * only Exponential has, such as its cart and its tag cloud. A link is shown only if its address exists here.
 */
final class FooterLinksMenuBuilder
{
    private const MENU_NAME = 'footer_links';

    private const LIMIT = 25;

    public function __construct(
        private readonly FactoryInterface $factory,
        private readonly LoadService $loadService,
        private readonly UrlMatcherInterface $urlMatcher,
        private readonly URLAliasService $urlAliasService,
        private readonly string $folderRemoteId,
    ) {}

    public function createMenu(): ItemInterface
    {
        $menu = $this->factory->createItem('root');

        try {
            $folder = $this->loadService->loadContentByRemoteId($this->folderRemoteId)->mainLocation;
        } catch (NotFoundException|UnauthorizedException) {
            return $menu;
        }

        if (!$folder instanceof Location || !$folder->isVisible) {
            return $menu;
        }

        $menu->setAttribute('location-id', $folder->id);

        $index = 0;
        foreach ($folder->getChildren(self::LIMIT) as $link) {
            if ($link->contentInfo->contentTypeIdentifier !== 'ng_menu_item' || !$this->isAvailable($link)) {
                continue;
            }

            $menu->addChild(
                $this->factory->createItem(
                    '',
                    ['ibexa_location' => $link, 'index' => $index++, 'menu_name' => self::MENU_NAME],
                ),
            );
        }

        return $menu;
    }

    private function isAvailable(Location $link): bool
    {
        $value = $link->content->getField('item_url')->value;
        $url = $value instanceof UrlValue ? trim((string) $value->link) : '';

        // Without an address of its own the item links to a content object
        if ($url === '' || preg_match('~^(?:[a-z][a-z0-9+.-]*:|//|#)~i', $url) === 1) {
            return true;
        }

        $path = parse_url($url, PHP_URL_PATH);
        if (in_array($path, [null, '', '/'], true)) {
            return true;
        }

        return $path !== false && ($this->isRoute($path) || $this->isContentPath($path));
    }

    private function isRoute(string $path): bool
    {
        // A link is opened with GET, whatever the request was that brought the visitor to this page
        $context = $this->urlMatcher->getContext();
        $this->urlMatcher->setContext((clone $context)->setMethod('GET'));

        try {
            $this->urlMatcher->match('/' . trim($path, '/'));
        } catch (MethodNotAllowedException|ResourceNotFoundException) {
            return false;
        } finally {
            $this->urlMatcher->setContext($context);
        }

        return true;
    }

    private function isContentPath(string $path): bool
    {
        try {
            $this->urlAliasService->lookup(trim($path, '/'));
        } catch (InvalidArgumentException|NotFoundException) {
            return false;
        }

        return true;
    }
}
