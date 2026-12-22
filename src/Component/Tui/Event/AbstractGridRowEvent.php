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

use Sylius\Component\Grid\Tui\GridPage;
use Sylius\Component\Grid\Tui\Widget\GridWidget;
use Symfony\Component\Tui\Event\AbstractEvent;

/**
 * An event about a row of a grid widget: its page and its index in the page.
 *
 * @experimental
 */
abstract class AbstractGridRowEvent extends AbstractEvent
{
    public function __construct(
        GridWidget $target,
        private readonly GridPage $page,
        private readonly int $rowIndex,
    ) {
        parent::__construct($target);
    }

    public function getPage(): GridPage
    {
        return $this->page;
    }

    public function getRowIndex(): int
    {
        return $this->rowIndex;
    }

    /**
     * The object (or array) of the row, as the driver of the grid returned it.
     */
    public function getItem(): mixed
    {
        return $this->page->items[$this->rowIndex] ?? null;
    }
}
