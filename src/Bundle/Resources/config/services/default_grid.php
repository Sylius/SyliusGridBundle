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
use Sylius\Component\Grid\FieldGuesser\ChainFieldGuesser;
use Sylius\Component\Grid\FieldGuesser\FieldGuesserInterface;
use Sylius\Component\Grid\FieldGuesser\LabelPropertyGuesser;
use Sylius\Component\Grid\FieldGuesser\LabelPropertyGuesserInterface;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    $services->defaults()
        ->public();

    $services->set('sylius_grid.field_guesser', ChainFieldGuesser::class)
        ->args([tagged_iterator('sylius_grid.field_guesser')]);

    $services->alias(FieldGuesserInterface::class, 'sylius_grid.field_guesser');

    $services->set('sylius_grid.label_property_guesser', LabelPropertyGuesser::class);

    $services->alias(LabelPropertyGuesserInterface::class, 'sylius_grid.label_property_guesser');

    $services->set('sylius_grid.default_grid_builder', DefaultGridBuilder::class)
        ->args([
            service('sylius_grid.field_guesser'),
            service('sylius_grid.label_property_guesser'),
        ]);

    $services->alias(DefaultGridBuilderInterface::class, 'sylius_grid.default_grid_builder');

    $services->set('sylius_grid.default_grid_provider', DefaultGridProvider::class)
        ->args([
            service('sylius.grid.array_to_definition_converter'),
            service('sylius_grid.field_guesser'),
            service('sylius_grid.default_grid_builder'),
            '%sylius_grid.default_grid%',
            service(DefaultGridActionsResolverInterface::class)->nullOnInvalid(),
            service('sylius.grid.mutator_collection'),
            service('sylius.grid.configuration_removals_handler'),
            service('sylius.grid.configuration_sorting_handler'),
        ])
        ->tag('sylius.grid_provider', ['key' => 'default', 'priority' => -300]);

    $services->alias(DefaultGridProvider::class, 'sylius_grid.default_grid_provider');
};
