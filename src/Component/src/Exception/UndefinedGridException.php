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

class UndefinedGridException extends \InvalidArgumentException
{
    /**
     * @param string $code
     */
    public function __construct($code)
    {
        parent::__construct(sprintf('Grid "%s" does not exist.', $code));
    }
}

if (!class_exists(\Sylius\Component\Grid\Exception\UndefinedGridException::class, false)) {
    class_alias(UndefinedGridException::class, \Sylius\Component\Grid\Exception\UndefinedGridException::class);
}
