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

namespace Sylius\Grid\Builder\ActionGroup;

use Sylius\Grid\Builder\Action\ActionInterface;

final class MainActionGroup
{
    public static function create(ActionInterface ...$actions): ActionGroupInterface
    {
        return ActionGroup::create(ActionGroupInterface::MAIN_GROUP, ...$actions);
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\ActionGroup\MainActionGroup::class, false)) {
    class_alias(MainActionGroup::class, \Sylius\Bundle\GridBundle\Builder\ActionGroup\MainActionGroup::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\ActionGroup\MainActionGroup::class, false)) {
    class_alias(MainActionGroup::class, \Sylius\Component\Grid\Builder\ActionGroup\MainActionGroup::class);
}
