<?php

declare(strict_types=1);

namespace App\DependencyInjection;

use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Yaml\Yaml;

use function array_diff;
use function array_filter;
use function array_key_first;
use function array_map;
use function array_merge;
use function array_reverse;
use function array_unique;
use function array_values;
use function file_get_contents;
use function in_array;

/**
 * Adds the settings that depend on the content of the database, with a lower priority than all others.
 *
 * The demo content of this project has fixed location IDs. On the database of an Exponential installation the core
 * package reads siteaccesses, languages, tree roots and the storage directory from that installation. It takes them
 * only where the project sets nothing, so the settings of the demo content must not be there then.
 */
final class DatabaseSettings
{
    public const SITE_GROUPS_PARAMETER = 'app.shared_database.site_groups';

    /** The group the core package puts the siteaccesses of the Exponential installation into */
    private const EXPONENTIAL_GROUP = 'exponential';

    private const FRONTEND_GROUP = 'frontend_group';

    public function __construct(private readonly string $configDir) {}

    /**
     * To be called when the whole configuration of the project is loaded.
     */
    public function load(ContainerBuilder $container): void
    {
        $file = $this->configDir . ($this->isShared($container) ? '/shared.yaml' : '/own.yaml');
        $container->addResource(new FileResource($file));

        /** @var array<string, array<string, mixed>> $configs */
        $configs = Yaml::parse((string) file_get_contents($file));

        foreach ($configs['parameters'] ?? [] as $name => $value) {
            if (!$container->hasParameter($name)) {
                $container->setParameter($name, $value);
            }
        }

        unset($configs['parameters']);

        foreach ($configs as $extension => $config) {
            $container->prependExtensionConfig($extension, $config);
        }
    }

    /**
     * Gives the siteaccesses of the Exponential installation a design and a language switch.
     *
     * To be called when the core package has added them.
     */
    public function prependSites(ContainerBuilder $container): void
    {
        if (!$this->isShared($container)) {
            return;
        }

        $groups = [];
        $languages = [];
        // The first configuration has the lowest priority
        foreach ($container->getExtensionConfig('ibexa') as $config) {
            $config = $container->getParameterBag()->resolveValue([
                'groups' => $config['siteaccess']['groups'] ?? [],
                'system' => array_filter(array_map(
                    static fn (?array $settings): ?string => $settings['languages'][0] ?? null,
                    $config['system'] ?? [],
                )),
            ]);
            foreach ($config['groups'] as $group => $members) {
                $groups[$group] = array_merge($groups[$group] ?? [], (array) $members);
            }
            $languages = array_merge($languages, $config['system']);
        }

        $sites = $this->getSites($container, $groups);
        if ($sites === []) {
            return;
        }

        $newGroups = [self::FRONTEND_GROUP => array_values(array_diff(array_merge(...array_values($sites)), $groups[self::FRONTEND_GROUP] ?? []))];
        $settings = [];

        foreach ($sites as $group => $siteAccesses) {
            $newGroups[$group] = array_values(array_diff($siteAccesses, $groups[$group] ?? []));

            foreach ($siteAccesses as $siteAccess) {
                $settings[$siteAccess]['translation_siteaccesses'] = $this->getTranslations($siteAccess, $siteAccesses, $languages);
            }
        }

        $container->prependExtensionConfig('ibexa', ['siteaccess' => ['groups' => $newGroups], 'system' => $settings]);
    }

    private function isShared(ContainerBuilder $container): bool
    {
        $root = null;
        foreach ($container->getExtensionConfig('ibexa') as $config) {
            $root = $config['shared_database']['exponential_root'] ?? $root;
        }

        return $root !== null;
    }

    /**
     * The public siteaccesses of the Exponential installation by the group that gives them their design.
     *
     * @param array<string, string[]> $groups
     *
     * @return array<string, string[]>
     */
    private function getSites(ContainerBuilder $container, array $groups): array
    {
        /** @var array<string, string[]> $siteGroups */
        $siteGroups = $container->getParameter(self::SITE_GROUPS_PARAMETER);

        $sites = [];
        foreach (array_unique($groups[self::EXPONENTIAL_GROUP] ?? []) as $siteAccess) {
            $group = null;
            $isOther = false;
            foreach ($groups as $name => $members) {
                if (in_array($name, [self::EXPONENTIAL_GROUP, self::FRONTEND_GROUP], true) || !in_array($siteAccess, $members, true)) {
                    continue;
                }
                if (isset($siteGroups[$name])) {
                    $group = $name;
                } else {
                    // An administration of the project, or a site with a design of its own
                    $isOther = true;
                }
            }

            if ($group === null && $isOther) {
                continue;
            }

            foreach (array_reverse($siteGroups) as $name => $members) {
                if ($group === null && in_array($siteAccess, $members, true)) {
                    $group = $name;
                }
            }

            $group ??= array_key_first($siteGroups);
            if ($group !== null) {
                $sites[$group][] = $siteAccess;
            }
        }

        return $sites;
    }

    /**
     * The siteaccess itself and the first one of every other language.
     *
     * @param string[] $siteAccesses
     * @param array<string, string> $languages the main language of every siteaccess
     *
     * @return string[]
     */
    private function getTranslations(string $siteAccess, array $siteAccesses, array $languages): array
    {
        $translations = [$languages[$siteAccess] ?? '' => $siteAccess];
        foreach ($siteAccesses as $other) {
            $translations[$languages[$other] ?? ''] ??= $other;
        }

        return array_values(array_filter(
            $siteAccesses,
            static fn (string $name): bool => in_array($name, $translations, true),
        ));
    }
}
