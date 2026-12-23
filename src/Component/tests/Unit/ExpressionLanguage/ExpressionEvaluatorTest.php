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

namespace Sylius\Grid\Tests\Unit\ExpressionLanguage;

use PHPUnit\Framework\TestCase;
use Sylius\Grid\ExpressionLanguage\ExpressionEvaluator;
use Sylius\Grid\ExpressionLanguage\ExpressionLanguageFactory;
use Sylius\Grid\ExpressionLanguage\VariablesCollectionAggregate;
use Sylius\Grid\ExpressionLanguage\VariablesCollectionInterface;
use Symfony\Component\ExpressionLanguage\ExpressionFunction;
use Symfony\Component\ExpressionLanguage\ExpressionFunctionProviderInterface;

final class ExpressionEvaluatorTest extends TestCase
{
    public function testEvaluatesExpressionsWithTheProvidedFunctionsAndVariables(): void
    {
        $provider = new class() implements ExpressionFunctionProviderInterface {
            public function getFunctions(): array
            {
                return [ExpressionFunction::fromPhp('strtoupper', 'shout')];
            }
        };

        $evaluator = new ExpressionEvaluator(
            (new ExpressionLanguageFactory([$provider]))(),
            new VariablesCollectionAggregate([
                $this->createVariablesCollection(['greeting' => 'hello', 'name' => 'overridden']),
                $this->createVariablesCollection(['punctuation' => '!']),
            ]),
        );

        $this->assertSame('HELLO GRID!', $evaluator->evaluateExpression("shout(greeting ~ ' ' ~ name) ~ punctuation", ['name' => 'grid']));
    }

    public function testAggregatesNoVariablesByDefault(): void
    {
        $this->assertSame([], (new VariablesCollectionAggregate())->getCollection());
    }

    /** @param array<string, mixed> $variables */
    private function createVariablesCollection(array $variables): VariablesCollectionInterface
    {
        return new class($variables) implements VariablesCollectionInterface {
            /** @param array<string, mixed> $variables */
            public function __construct(private readonly array $variables)
            {
            }

            public function getCollection(): array
            {
                return $this->variables;
            }
        };
    }
}
