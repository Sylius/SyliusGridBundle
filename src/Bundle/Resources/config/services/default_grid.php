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

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use Sylius\Bundle\GridBundle\DefaultGrid\DefaultGridActionsResolverInterface;
use Sylius\Bundle\GridBundle\DefaultGrid\DefaultGridBuilder;
use Sylius\Bundle\GridBundle\DefaultGrid\DefaultGridBuilderInterface;
use Sylius\Bundle\GridBundle\DefaultGrid\DefaultGridProvider;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->public();

    $services->set('sylius.grid.default_grid_builder', DefaultGridBuilder::class)
        ->args([service('sylius.grid.field_guesser')]);

    $services->alias(DefaultGridBuilderInterface::class, 'sylius.grid.default_grid_builder');

    $services->set('sylius.grid.default_grid_provider', DefaultGridProvider::class)
        ->args([
            service('sylius.grid.array_to_definition_converter'),
            service('sylius.grid.field_guesser'),
            service('sylius.grid.default_grid_builder'),
            '%sylius.grid.default_grid%',
            service(DefaultGridActionsResolverInterface::class)->nullOnInvalid(),
            service('sylius.grid.mutator_collection'),
            service('sylius.grid.configuration_removals_handler'),
            service('sylius.grid.configuration_sorting_handler'),
        ])
        ->tag('sylius.grid_provider', ['key' => 'default', 'priority' => -300]);

    $services->alias(DefaultGridProvider::class, 'sylius.grid.default_grid_provider');
};
