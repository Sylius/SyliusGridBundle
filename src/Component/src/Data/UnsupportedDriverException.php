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

namespace Sylius\Grid\Data;

class UnsupportedDriverException extends \InvalidArgumentException
{
    public function __construct(string $name)
    {
        parent::__construct(sprintf('Grid data driver "%s" is not supported.', $name));
    }
}

if (!class_exists(\Sylius\Component\Grid\Data\UnsupportedDriverException::class, false)) {
    class_alias(UnsupportedDriverException::class, \Sylius\Component\Grid\Data\UnsupportedDriverException::class);
}
