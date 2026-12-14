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

namespace Sylius\Bundle\GridBundle\Builder\ActionGroup;

\trigger_deprecation('sylius/grid-bundle', '1.17', '"%s" is deprecated, use "%s" instead.', SubItemActionGroup::class, \Sylius\Component\Grid\Builder\ActionGroup\SubItemActionGroup::class);

class_exists(\Sylius\Component\Grid\Builder\ActionGroup\SubItemActionGroup::class);

if (false) {
    final class SubItemActionGroup extends \Sylius\Component\Grid\Builder\ActionGroup\SubItemActionGroup
    {
    }
}
