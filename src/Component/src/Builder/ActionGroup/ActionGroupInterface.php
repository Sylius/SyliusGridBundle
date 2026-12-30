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

interface ActionGroupInterface
{
    public const MAIN_GROUP = 'main';

    public const ITEM_GROUP = 'item';

    public const SUB_ITEM_GROUP = 'subitem';

    public const BULK_GROUP = 'bulk';

    public static function create(string $name, ActionInterface ...$actions): self;

    public function getName(): string;

    public function addAction(ActionInterface $action): self;

    public function removeAction(string $name): self;

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}

if (!interface_exists(\Sylius\Bundle\GridBundle\Builder\ActionGroup\ActionGroupInterface::class, false)) {
    class_alias(ActionGroupInterface::class, \Sylius\Bundle\GridBundle\Builder\ActionGroup\ActionGroupInterface::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\ActionGroup\ActionGroupInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Builder\ActionGroup\ActionGroupInterface::class, false)) {
    class_alias(ActionGroupInterface::class, \Sylius\Component\Grid\Builder\ActionGroup\ActionGroupInterface::class);
}
