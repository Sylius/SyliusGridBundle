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

use Arkitect\ClassSet;
use Arkitect\CLI\Config;
use Arkitect\Expression\ForClasses\NotDependsOnTheseNamespaces;
use Arkitect\Expression\ForClasses\ResideInOneOfTheseNamespaces;
use Arkitect\Rules\Rule;

return static function (Config $config): void {
    $classSet = ClassSet::fromDir(__DIR__ . '/src')
        ->excludePath('Component/tests')
        ->excludePath('Component/legacy');

    $config->add(
        $classSet,
        Rule::allClasses()
            ->that(new ResideInOneOfTheseNamespaces('Sylius\Grid'))
            // The deprecated grid interface and PHPCR ODM driver are supported until 2.0
            ->should(new NotDependsOnTheseNamespaces(['Sylius\Bundle\GridBundle'], ['Sylius\Bundle\GridBundle\Grid\GridInterface', 'Sylius\Bundle\GridBundle\Doctrine\PHPCRODM\Driver']))
            ->because('the bundle namespace only keeps deprecated names'),
    );
};
