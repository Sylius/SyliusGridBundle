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

use Sylius\Component\Grid\Tui\Widget\FormWidget;
use Symfony\Component\Tui\Event\AbstractEvent;

/**
 * A form widget is left without submitting it (escape by default).
 *
 * @experimental
 */
class FormCancelEvent extends AbstractEvent
{
    public function __construct(FormWidget $target)
    {
        parent::__construct($target);
    }
}
