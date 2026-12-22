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

namespace Sylius\Component\Grid\Tui;

use Sylius\Component\Grid\Definition\Field;

/**
 * Renders a field of a row for the terminal, as HTML or plain text: the tags and control characters are dropped afterwards.
 *
 * @experimental
 */
interface FieldRendererInterface
{
    public function render(Field $field, mixed $data): string;
}
