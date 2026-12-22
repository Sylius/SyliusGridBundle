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

namespace Sylius\Component\Grid\Tui\Event;

use Sylius\Component\Grid\Tui\Widget\MenuWidget;
use Symfony\Component\Tui\Event\AbstractEvent;

/**
 * An item of a menu widget is chosen (enter by default).
 *
 * @experimental
 */
class MenuSelectEvent extends AbstractEvent
{
    public function __construct(
        MenuWidget $target,
        private readonly string $value,
    ) {
        parent::__construct($target);
    }

    public function getValue(): string
    {
        return $this->value;
    }
}
