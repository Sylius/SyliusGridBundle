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

namespace Sylius\Grid\Builder\Action;

final class DeleteAction
{
    /**
     * @param array<string, mixed> $options
     */
    public static function create(array $options = []): ActionInterface
    {
        $action = Action::create('delete', 'delete');
        $action->setLabel('sylius.ui.delete');
        $action->setOptions($options);

        return $action;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\Action\DeleteAction::class, false)) {
    class_alias(DeleteAction::class, \Sylius\Bundle\GridBundle\Builder\Action\DeleteAction::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\Action\DeleteAction::class, false)) {
    class_alias(DeleteAction::class, \Sylius\Component\Grid\Builder\Action\DeleteAction::class);
}
