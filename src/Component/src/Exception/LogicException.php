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

class LogicException extends \LogicException implements ExceptionInterface
{
}

if (!class_exists(\Sylius\Component\Grid\Exception\LogicException::class, false)) {
    class_alias(LogicException::class, \Sylius\Component\Grid\Exception\LogicException::class);
}
