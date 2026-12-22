<?php

/*
 * This file is part of the Sylius package.
 *
 * (c) Sylius Sp. z o.o.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Sylius\Bundle\GridBundle\DependencyInjection\Compiler;

use Sylius\Bundle\GridBundle\Command\StubGridTui;
use Sylius\Bundle\GridBundle\Command\StubMakeGrid;
use Sylius\Bundle\GridBundle\Maker\MakeGrid;
use Sylius\Component\Grid\Tui\GridBrowserInterface;
use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\Tui\Tui;

final class RegisterStubCommandsPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$this->isMakerEnabled($container)) {
            $container->register(StubMakeGrid::class)->setClass(StubMakeGrid::class)->addTag('console.command');
            $container->removeDefinition('sylius.grid.maker');
            $container->removeAlias('sylius_grid.maker');
            $container->removeAlias(MakeGrid::class);
        }

        if (!class_exists(Tui::class)) {
            $container->register(StubGridTui::class)->setClass(StubGridTui::class)->addTag('console.command');
            $container->removeDefinition('sylius_grid.console.command.grid_tui');
            $container->removeDefinition('sylius_grid.tui.browser');
            $container->removeAlias(GridBrowserInterface::class);
        }
    }

    private function isMakerEnabled(ContainerBuilder $container): bool
    {
        if (!class_exists(MakerBundle::class)) {
            return false;
        }

        /** @var array<string, class-string> $bundles */
        $bundles = $container->getParameter('kernel.bundles');

        return in_array(MakerBundle::class, $bundles, true);
    }
}
