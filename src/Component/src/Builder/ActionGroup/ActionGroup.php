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

final class ActionGroup implements ActionGroupInterface
{
    private string $name;

    /** @var array<string, ActionInterface> */
    private array $actions = [];

    private function __construct(string $name)
    {
        $this->name = $name;
    }

    public static function create(string $name, ActionInterface ...$actions): ActionGroupInterface
    {
        $actionGroup = new self($name);

        foreach ($actions as $action) {
            $actionGroup->addAction($action);
        }

        return $actionGroup;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function addAction(ActionInterface $action): ActionGroupInterface
    {
        $this->actions[$action->getName()] = $action;

        return $this;
    }

    public function removeAction(string $name): ActionGroupInterface
    {
        unset($this->actions[$name]);

        return $this;
    }

    public function toArray(): array
    {
        if (count($this->actions) <= 0) {
            return [];
        }

        $output = [];

        foreach ($this->actions as $name => $action) {
            $output[$name] = $action->toArray();
        }

        return $output;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Builder\ActionGroup\ActionGroup::class, false)) {
    class_alias(ActionGroup::class, \Sylius\Bundle\GridBundle\Builder\ActionGroup\ActionGroup::class);
}

if (!class_exists(\Sylius\Component\Grid\Builder\ActionGroup\ActionGroup::class, false)) {
    class_alias(ActionGroup::class, \Sylius\Component\Grid\Builder\ActionGroup\ActionGroup::class);
}
