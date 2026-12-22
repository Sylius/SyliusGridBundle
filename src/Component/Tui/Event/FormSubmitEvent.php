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
 * The values of a form widget are submitted (enter by default).
 *
 * @experimental
 */
class FormSubmitEvent extends AbstractEvent
{
    /**
     * @param array<string, string|list<string>> $values the value of each input by key
     */
    public function __construct(
        FormWidget $target,
        private readonly array $values,
    ) {
        parent::__construct($target);
    }

    /**
     * @return array<string, string|list<string>>
     */
    public function getValues(): array
    {
        return $this->values;
    }
}
