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

interface MemberOfAwareExpressionBuilderInterface extends ExpressionBuilderInterface
{
    /**
     * @param mixed $value
     *
     * @return mixed
     */
    public function memberOf($value, string $field);
}

if (!class_exists(\Sylius\Component\Grid\Data\MemberOfAwareExpressionBuilderInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Data\MemberOfAwareExpressionBuilderInterface::class, false)) {
    class_alias(MemberOfAwareExpressionBuilderInterface::class, \Sylius\Component\Grid\Data\MemberOfAwareExpressionBuilderInterface::class);
}
