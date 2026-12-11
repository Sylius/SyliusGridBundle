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

namespace Sylius\Component\Grid\Tests\Dummy\FieldGuesser;

final class Publisher
{
    private ?string $name = null;

    public function getName(): ?string
    {
        return $this->name;
    }
}
