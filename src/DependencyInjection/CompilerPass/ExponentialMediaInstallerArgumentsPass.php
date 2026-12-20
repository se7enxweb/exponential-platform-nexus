<?php

/**
 * @copyright Copyright (C) Exponential Platform Contributors. All rights reserved.
 * @license For full copyright and license information view LICENSE file distributed with this source code.
 */
declare(strict_types=1);

namespace App\DependencyInjection\CompilerPass;

use App\RepositoryInstaller\Installer\ExponentialMediaInstaller;
use Ibexa\Bundle\RepositoryInstaller\Installer\CoreInstaller;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function array_key_exists;
use function class_exists;
use function in_array;

/**
 * Gives ExponentialMediaInstaller the constructor arguments that autowiring
 * cannot resolve, the way the core's own CoreInstaller service definition
 * does.
 *
 * Newer 4.6 releases of the core add $doctrineMigrationsEnabled (a bool read
 * from %ibexa.installer.doctrine_migrations.enabled%) and the optional
 * $taggedMigrationsRunner to CoreInstaller::__construct(). The core's
 * definition sets both explicitly; a subclass that is only autowired fails
 * with "argument $doctrineMigrationsEnabled ... is type-hinted bool, you
 * should configure its value explicitly". Each argument is copied from the
 * core's definition, and only when the installed CoreInstaller has it, so the
 * project builds on core releases with and without these arguments.
 */
final class ExponentialMediaInstallerArgumentsPass implements CompilerPassInterface
{
    private const ARGUMENTS = ['doctrineMigrationsEnabled', 'taggedMigrationsRunner'];

    public function process(ContainerBuilder $container): void
    {
        if (
            !$container->hasDefinition(ExponentialMediaInstaller::class)
            || !$container->hasDefinition(CoreInstaller::class)
            || !class_exists(CoreInstaller::class)
        ) {
            return;
        }

        $constructor = (new ReflectionClass(CoreInstaller::class))->getConstructor();
        if ($constructor === null) {
            return;
        }

        $parameters = [];
        foreach ($constructor->getParameters() as $parameter) {
            $parameters[] = $parameter->getName();
        }

        $coreArguments = $container->getDefinition(CoreInstaller::class)->getArguments();
        $definition = $container->getDefinition(ExponentialMediaInstaller::class);

        foreach (self::ARGUMENTS as $name) {
            $key = '$' . $name;
            if (
                in_array($name, $parameters, true)
                && array_key_exists($key, $coreArguments)
                && !array_key_exists($key, $definition->getArguments())
            ) {
                $definition->setArgument($key, $coreArguments[$key]);
            }
        }
    }
}
