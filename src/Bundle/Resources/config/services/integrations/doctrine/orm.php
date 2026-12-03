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

use Sylius\Bundle\GridBundle\Doctrine\DBAL\Driver as DBALDriver;
use Sylius\Bundle\GridBundle\Doctrine\ORM\Driver as ORMDriver;
use Sylius\Bundle\GridBundle\Doctrine\ORM\FieldGuesser as ORMFieldGuesser;
use Sylius\Bundle\GridBundle\FieldGuesser\FieldGuesserInterface;

return static function (ContainerConfigurator $container) {
    $services = $container->services();

    $services->defaults()
        ->public();

    $services->set('sylius.grid_driver.doctrine.orm', ORMDriver::class)
        ->args([service('doctrine')])
        ->tag('sylius.grid_driver', ['alias' => 'doctrine/orm']);

    $services->alias(ORMDriver::class, 'sylius.grid_driver.doctrine.orm');

    $services->set('sylius.grid_driver.doctrine.dbal', DBALDriver::class)
        ->args([service('doctrine.dbal.default_connection')])
        ->tag('sylius.grid_driver', ['alias' => 'doctrine/dbal']);

    $services->alias(DBALDriver::class, 'sylius.grid_driver.doctrine.dbal');

    $services->set('sylius.grid.field_guesser.doctrine.orm', ORMFieldGuesser::class)
        ->args([service('doctrine')]);

    $services->alias('sylius.grid.field_guesser', 'sylius.grid.field_guesser.doctrine.orm');
    $services->alias(FieldGuesserInterface::class, 'sylius.grid.field_guesser');
};
