<?php

declare(strict_types=1);

namespace App\NamedObject;

use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\Repository\Exceptions\UnauthorizedException;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Netgen\Bundle\IbexaSiteApiBundle\NamedObject\Provider;
use Netgen\IbexaSiteApi\API\Exceptions\TranslationNotMatchedException;
use Netgen\IbexaSiteApi\API\LoadService;
use Netgen\IbexaSiteApi\API\Values\Content;
use Netgen\IbexaSiteApi\API\Values\Location;
use Netgen\TagsBundle\API\Repository\Values\Tags\Tag;
use Psr\Log\LoggerInterface;

use function is_string;
use function sprintf;

/**
 * Finds the site info also by the remote ID of its content, and does without it when it is missing.
 *
 * Every page needs the site info: name, logo, menus and footer come from it. In a database shared with Exponential its
 * location has other IDs in every installation, only the remote ID of the content is always the same. If there is none,
 * the home page takes its place: it has no such fields, so these parts of the page stay empty.
 */
final class SiteInfoProvider extends Provider
{
    private const SITE_INFO = 'site_info';

    /** @var array<string, Location> */
    private array $siteInfos = [];

    public function __construct(
        private readonly Provider $provider,
        private readonly LoadService $loadService,
        private readonly ConfigResolverInterface $configResolver,
        private readonly LoggerInterface $logger,
    ) {}

    public function hasContent(string $name): bool
    {
        return $this->provider->hasContent($name);
    }

    public function getContent(string $name): Content
    {
        return $this->provider->getContent($name);
    }

    public function hasLocation(string $name): bool
    {
        return $this->provider->hasLocation($name);
    }

    public function getLocation(string $name): Location
    {
        if ($name !== self::SITE_INFO) {
            return $this->provider->getLocation($name);
        }

        $id = $this->configResolver->getParameter('locations.site_info.id', 'ngsite');

        return $this->siteInfos[(string) $id] ??= $this->loadSiteInfo($id);
    }

    public function hasTag(string $name): bool
    {
        return $this->provider->hasTag($name);
    }

    public function getTag(string $name): Tag
    {
        return $this->provider->getTag($name);
    }

    private function loadSiteInfo(int|string|null $id): Location
    {
        if ($id !== null) {
            try {
                return $this->provider->getLocation(self::SITE_INFO);
            } catch (NotFoundException|TranslationNotMatchedException|UnauthorizedException) {
                // It can be the remote ID of the content
            }
        }

        if (is_string($id)) {
            try {
                $location = $this->loadService->loadContentByRemoteId($id)->mainLocation;
                if ($location instanceof Location) {
                    return $location;
                }
            } catch (NotFoundException|TranslationNotMatchedException|UnauthorizedException) {
                // Reported below
            }
        }

        $this->logger->error(sprintf(
            'The site info "%s" cannot be loaded: site name, logo, menus and footer are left out. Set the parameter "ngsite.<siteaccess or group>.locations.site_info.id".',
            $id ?? '',
        ));

        return $this->provider->getLocation('homepage');
    }
}
