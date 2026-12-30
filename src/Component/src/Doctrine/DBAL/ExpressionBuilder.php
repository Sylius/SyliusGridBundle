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

namespace Sylius\Grid\Doctrine\DBAL;

use Doctrine\DBAL\ParameterType;
use Doctrine\DBAL\Query\Expression\CompositeExpression;
use Doctrine\DBAL\Query\QueryBuilder;
use Sylius\Grid\Data\ExpressionBuilderInterface;

final class ExpressionBuilder implements ExpressionBuilderInterface
{
    private QueryBuilder $queryBuilder;

    public function __construct(QueryBuilder $queryBuilder)
    {
        $this->queryBuilder = $queryBuilder;
    }

    /**
     * @param CompositeExpression|string ...$expressions
     */
    public function andX(...$expressions)
    {
        return $this->queryBuilder->expr()->and(...$expressions);
    }

    /**
     * @param CompositeExpression|string ...$expressions
     */
    public function orX(...$expressions)
    {
        return $this->queryBuilder->expr()->or(...$expressions);
    }

    /**
     * @param mixed $value
     */
    public function comparison(string $field, string $operator, $value)
    {
        return $this->queryBuilder->expr()->comparison($field, $operator, $this->createParameter($value));
    }

    public function equals(string $field, $value)
    {
        $this->queryBuilder->setParameter($field, $value);

        return $this->queryBuilder->expr()->eq($field, ':' . $field);
    }

    public function notEquals(string $field, $value)
    {
        $this->queryBuilder->setParameter($field, $value);

        return $this->queryBuilder->expr()->neq($field, ':' . $field);
    }

    public function lessThan(string $field, $value)
    {
        $this->queryBuilder->setParameter($field, $value);

        return $this->queryBuilder->expr()->lt($field, ':' . $field);
    }

    public function lessThanOrEqual(string $field, $value)
    {
        $this->queryBuilder->setParameter($field, $value);

        return $this->queryBuilder->expr()->lte($field, ':' . $field);
    }

    public function greaterThan(string $field, $value)
    {
        $this->queryBuilder->setParameter($field, $value);

        return $this->queryBuilder->expr()->gt($field, ':' . $field);
    }

    public function greaterThanOrEqual(string $field, $value)
    {
        $this->queryBuilder->setParameter($field, $value);

        return $this->queryBuilder->expr()->gte($field, ':' . $field);
    }

    /**
     * @param array<array-key, mixed> $values
     */
    public function in(string $field, array $values)
    {
        return $this->queryBuilder->expr()->in($field, $this->createParameters($values));
    }

    /**
     * @param array<array-key, mixed> $values
     */
    public function notIn(string $field, array $values)
    {
        return $this->queryBuilder->expr()->notIn($field, $this->createParameters($values));
    }

    public function isNull(string $field)
    {
        return $this->queryBuilder->expr()->isNull($field);
    }

    public function isNotNull(string $field)
    {
        return $this->queryBuilder->expr()->isNotNull($field);
    }

    public function like(string $field, string $pattern)
    {
        return $this->queryBuilder->expr()->like($field, $this->queryBuilder->expr()->literal($pattern));
    }

    public function notLike(string $field, string $pattern)
    {
        return $this->queryBuilder->expr()->notLike($field, $this->queryBuilder->expr()->literal($pattern));
    }

    public function orderBy(string $field, string $direction)
    {
        return $this->queryBuilder->orderBy($field, $direction);
    }

    public function addOrderBy(string $field, string $direction)
    {
        return $this->queryBuilder->addOrderBy($field, $direction);
    }

    /**
     * @param array<array-key, mixed> $values
     *
     * @return string[]
     */
    private function createParameters(array $values): array
    {
        return array_map($this->createParameter(...), array_values($values));
    }

    private function createParameter(mixed $value): string
    {
        return $this->queryBuilder->createNamedParameter($value, match (true) {
            is_int($value) => ParameterType::INTEGER,
            is_bool($value) => ParameterType::BOOLEAN,
            default => ParameterType::STRING,
        });
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Doctrine\DBAL\ExpressionBuilder::class, false)) {
    class_alias(ExpressionBuilder::class, \Sylius\Bundle\GridBundle\Doctrine\DBAL\ExpressionBuilder::class);
}
