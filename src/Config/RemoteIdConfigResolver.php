<?php

declare(strict_types=1);

namespace App\Config;

use Doctrine\DBAL\Exception as DatabaseException;
use Ibexa\Contracts\Core\Persistence\Handler as PersistenceHandler;
use Ibexa\Contracts\Core\Repository\Exceptions\NotFoundException;
use Ibexa\Contracts\Core\SiteAccess\ConfigResolverInterface;
use Ibexa\Core\MVC\Exception\ParameterNotFoundException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ServiceLocator;

use function is_string;
use function preg_match;
use function sprintf;

/**
 * Lets locations be configured by a remote ID where the platform and its bundles know location IDs only.
 *
 * Location IDs differ in every database shared with Exponential, the remote IDs of its demo content do not. A remote ID
 * can be that of the location or of its content.
 *
 * - The tree root is taken from the parameter "ngsite.<siteaccess or group>.locations.tree_root.id" if neither the
 *   project nor the settings of Exponential name one, and with it the sitemap.
 * - The parent locations of the layout components. A type whose location does not exist is left out.
 */
final class RemoteIdConfigResolver implements ConfigResolverInterface
{
    private const TREE_ROOT = 'content.tree_root.location_id';

    private const COMPONENTS = 'ibexa_component.parent_locations';

    private const SITEMAP = 'sitemap_includes';

    /** The root of all content, the default of the platform */
    private const CONTENT_ROOT_ID = 2;

    private bool $isResolving = false;

    /** @var array<string, int> 0 if there is none */
    private array $locationIds = [];

    /**
     * @param ServiceLocator $services "config_resolver", the chain this resolver is a part of, and "persistence_handler"
     */
    public function __construct(
        private readonly ServiceLocator $services,
        private readonly LoggerInterface $logger,
    ) {}

    public function getParameter(string $paramName, ?string $namespace = null, ?string $scope = null): mixed
    {
        $isKnown = match ($paramName) {
            self::TREE_ROOT => $namespace === null || $namespace === 'ibexa.site_access.config',
            self::COMPONENTS => $namespace === 'netgen_layouts',
            self::SITEMAP => $namespace === 'nova_ezseo',
            default => false,
        };

        if (!$isKnown || $this->isResolving) {
            // The next resolver of the chain is asked
            throw new ParameterNotFoundException($paramName, $namespace ?? '', [$scope ?? '']);
        }

        $value = $this->getConfigured($paramName, $namespace, $scope);

        return match ($paramName) {
            self::TREE_ROOT => $this->getTreeRoot((int) $value, $scope),
            self::COMPONENTS => $this->getComponentLocations($value),
            default => $this->getSitemap($value, $scope),
        };
    }

    public function hasParameter(string $paramName, ?string $namespace = null, ?string $scope = null): bool
    {
        // The other resolvers of the chain know whether it is configured
        return false;
    }

    public function setDefaultNamespace(string $defaultNamespace): void
    {
        // Only parameters with a fixed namespace are resolved here
    }

    public function getDefaultNamespace(): string
    {
        return 'ngsite';
    }

    private function getTreeRoot(int $configuredId, ?string $scope): int
    {
        if ($configuredId !== self::CONTENT_ROOT_ID) {
            return $configuredId;
        }

        try {
            $id = $this->getConfigured('locations.tree_root.id', 'ngsite', $scope);
        } catch (ParameterNotFoundException) {
            return $configuredId;
        }

        return is_string($id) ? $this->getLocationId($id) ?? $configuredId : $configuredId;
    }

    /**
     * @param array<string, int|string> $locations
     *
     * @return array<string, int>
     */
    private function getComponentLocations(array $locations): array
    {
        $locationIds = [];
        foreach ($locations as $contentType => $id) {
            $locationId = $this->getLocationId($id);
            if ($locationId !== null) {
                $locationIds[$contentType] = $locationId;
            }
        }

        return $locationIds;
    }

    /**
     * @param array<string, mixed> $sitemap
     *
     * @return array<string, mixed>
     */
    private function getSitemap(array $sitemap, ?string $scope): array
    {
        if (($sitemap['subtrees'] ?? []) === []) {
            $sitemap['subtrees'] = [$this->getTreeRoot((int) $this->getConfigured(self::TREE_ROOT, null, $scope), $scope)];
        }

        return $sitemap;
    }

    private function getConfigured(string $paramName, ?string $namespace, ?string $scope): mixed
    {
        $this->isResolving = true;

        try {
            return $this->services->get('config_resolver')->getParameter($paramName, $namespace, $scope);
        } finally {
            $this->isResolving = false;
        }
    }

    private function getLocationId(int|string $id): ?int
    {
        if (preg_match('/^\d+$/', (string) $id) === 1) {
            return (int) $id;
        }

        if (!isset($this->locationIds[$id])) {
            // A location that is missing is looked for, and reported, once in a request
            $this->locationIds[$id] = $this->loadLocationId($id) ?? 0;
        }

        return $this->locationIds[$id] !== 0 ? $this->locationIds[$id] : null;
    }

    private function loadLocationId(string $remoteId): ?int
    {
        /** @var PersistenceHandler $persistence the repository needs the settings that are resolved here */
        $persistence = $this->services->get('persistence_handler');

        try {
            try {
                return $persistence->locationHandler()->loadByRemoteId($remoteId)->id;
            } catch (NotFoundException) {
                $mainLocationId = $persistence->contentHandler()->loadContentInfoByRemoteId($remoteId)->mainLocationId;
                if ($mainLocationId !== null) {
                    return (int) $mainLocationId;
                }
            }
        } catch (DatabaseException|NotFoundException) {
            // Reported below
        }

        $this->logger->warning(sprintf(
            'There is no location with the remote ID "%s", what is set up with it is left out. The remote IDs are the parameters "ngsite.<siteaccess or group>.locations.*.id".',
            $remoteId,
        ));

        return null;
    }
}
