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

namespace Sylius\Grid\Exception;

class InvalidArgumentException extends \InvalidArgumentException implements ExceptionInterface
{
}

if (!class_exists(\Sylius\Component\Grid\Exception\InvalidArgumentException::class, false)) {
    class_alias(InvalidArgumentException::class, \Sylius\Component\Grid\Exception\InvalidArgumentException::class);
}
