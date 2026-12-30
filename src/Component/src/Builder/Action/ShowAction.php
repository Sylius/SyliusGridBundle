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

final class ShowAction
{
    /**
     * @param array<string, mixed> $options
     */
    public static function create(array $options = []): ActionInterface
    {
        $action = Action::create('show', 'show');
        $action->setLabel('sylius.ui.show');
        $action->setOptions($options);

        return $action;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\Action\ShowAction::class, false)) {
    class_alias(ShowAction::class, \Sylius\Bundle\GridBundle\Builder\Action\ShowAction::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\Action\ShowAction::class, false)) {
    class_alias(ShowAction::class, \Sylius\Component\Grid\Builder\Action\ShowAction::class);
}
