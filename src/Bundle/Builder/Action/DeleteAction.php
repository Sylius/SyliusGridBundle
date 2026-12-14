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

namespace Sylius\Bundle\GridBundle\Builder\Action;

\trigger_deprecation('sylius/grid-bundle', '1.17', '"%s" is deprecated, use "%s" instead.', DeleteAction::class, \Sylius\Component\Grid\Builder\Action\DeleteAction::class);

class_exists(\Sylius\Component\Grid\Builder\Action\DeleteAction::class);

if (false) {
    final class DeleteAction extends \Sylius\Component\Grid\Builder\Action\DeleteAction
    {
    }
}
