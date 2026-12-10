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

use Sylius\Bundle\GridBundle\Form\Type\Filter\MoneyFilterType;
use Sylius\Component\Grid\Filter\MoneyFilter;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->defaults()
        ->public();

    $services->set('sylius.grid_filter.money', MoneyFilter::class)
        ->tag('sylius.grid_filter', ['type' => 'money', 'form_type' => MoneyFilterType::class]);

    $services->alias('sylius_grid.filter.money', 'sylius.grid_filter.money');
    $services->alias(MoneyFilter::class, 'sylius.grid_filter.money');

    $services->set('sylius.form.type.grid_filter.money', MoneyFilterType::class)
        ->tag('form.type');

    $services->alias('sylius_grid.form.type.filter.money', 'sylius.form.type.grid_filter.money');
    $services->alias(MoneyFilterType::class, 'sylius.form.type.grid_filter.money');
};
