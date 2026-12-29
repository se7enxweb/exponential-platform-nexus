<?php

declare(strict_types=1);

namespace App\EventListener;

use Doctrine\DBAL\Schema\AbstractAsset;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

use function is_string;
use function str_contains;
use function str_starts_with;

/**
 * Shows the list of executed migrations of Exponential Platform Layouts to the commands which manage these migrations.
 *
 * All tables of the layouts are hidden from Doctrine, so that it does not remove them as unknown. Without its list, the
 * commands called with the configuration of the layouts would report every migration as open.
 */
#[AutoconfigureTag('doctrine.dbal.schema_filter')]
final class LayoutsMigrationsFilter
{
    private const string TABLE = 'nglayouts_migration_versions';

    private bool $isVisible = false;

    public function __invoke(AbstractAsset|string $asset): bool
    {
        return $this->isVisible || ($asset instanceof AbstractAsset ? $asset->getName() : $asset) !== self::TABLE;
    }

    #[AsEventListener(event: ConsoleEvents::COMMAND)]
    public function onConsoleCommand(ConsoleCommandEvent $event): void
    {
        $configuration = $event->getInput()->getParameterOption('--configuration');

        $this->isVisible = str_starts_with((string) $event->getCommand()?->getName(), 'doctrine:migrations:')
            && is_string($configuration)
            && str_contains($configuration, 'layouts-core/migrations/');
    }
}
