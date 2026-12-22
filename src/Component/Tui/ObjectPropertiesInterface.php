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

/**
 * The properties shown for the object of a row: decorate it to hide or add some.
 *
 * @experimental
 */
interface ObjectPropertiesInterface
{
    /**
     * @return array<string, string> the text of each value by property name
     */
    public function toText(mixed $data): array;
}
