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

namespace Sylius\Grid\ExpressionLanguage;

/**
 * @experimental
 */
interface ExpressionEvaluatorInterface
{
    /** @param array<string, mixed> $variables */
    public function evaluateExpression(string $expression, array $variables = []): mixed;
}

if (!class_exists(\Sylius\Component\Grid\ExpressionLanguage\ExpressionEvaluatorInterface::class, false) && !interface_exists(\Sylius\Component\Grid\ExpressionLanguage\ExpressionEvaluatorInterface::class, false)) {
    class_alias(ExpressionEvaluatorInterface::class, \Sylius\Component\Grid\ExpressionLanguage\ExpressionEvaluatorInterface::class);
}
