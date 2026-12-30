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

use Sylius\Grid\Parameters;

interface DataSourceInterface
{
    public const CONDITION_AND = 'and';

    public const CONDITION_OR = 'or';

    /**
     * @param mixed $expression
     */
    public function restrict($expression, string $condition = self::CONDITION_AND): void;

    public function getExpressionBuilder(): ExpressionBuilderInterface;

    /**
     * @return mixed
     */
    public function getData(Parameters $parameters);
}

if (!class_exists(\Sylius\Component\Grid\Data\DataSourceInterface::class, false) && !interface_exists(\Sylius\Component\Grid\Data\DataSourceInterface::class, false)) {
    class_alias(DataSourceInterface::class, \Sylius\Component\Grid\Data\DataSourceInterface::class);
}
