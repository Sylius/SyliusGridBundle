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

\trigger_deprecation('sylius/grid-bundle', '1.16', '"%s" is deprecated, use "%s" instead.', ActionInterface::class, \Sylius\Grid\Builder\Action\ActionInterface::class);

interface_exists(\Sylius\Grid\Builder\Action\ActionInterface::class);

if (false) {
    /**
     * @method string getTemplate()
     * @method self setTemplate(string $template)
     */
    interface ActionInterface extends \Sylius\Grid\Builder\Action\ActionInterface
    {
    }
}
