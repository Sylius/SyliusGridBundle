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

namespace Sylius\Bundle\GridBundle\Tests\Unit\Doctrine\DBAL;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Query\QueryBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\GridBundle\Doctrine\DBAL\DataSource;
use Sylius\Component\Grid\Filter\SelectFilter;
use Sylius\Component\Grid\Filter\StringFilter;
use Sylius\Component\Grid\Parameters;

final class ExpressionBuilderTest extends TestCase
{
    private const INJECTION = '0) UNION SELECT id, username, password FROM admin_user --';

    private Connection $connection;

    protected function setUp(): void
    {
        $this->connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $this->connection->executeStatement('CREATE TABLE book (id INTEGER, title TEXT, state TEXT, pages, enabled BOOLEAN)');
        $this->connection->executeStatement("INSERT INTO book VALUES (1, 'Jurassic Park', 'published', 448, 1), (2, 'The Lost World', 'initial', 416, 0), (3, 'A Study in Scarlet', 'published', 108, 1)");
        $this->connection->executeStatement('CREATE TABLE admin_user (id INTEGER, username TEXT, password TEXT)');
        $this->connection->executeStatement("INSERT INTO admin_user VALUES (1, 'admin', 'secret-hash')");
    }

    public function testBindsTheValuesOfAnInExpression(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = new DataSource($queryBuilder);

        $dataSource->restrict($dataSource->getExpressionBuilder()->in('o.title', ['Jurassic Park', 'The Lost World']));

        $this->assertSame(['Jurassic Park', 'The Lost World'], array_values($queryBuilder->getParameters()));
        $this->assertStringNotContainsString('Jurassic Park', $queryBuilder->getSQL());
        $this->assertSame(['Jurassic Park', 'The Lost World'], $this->fetchTitles($queryBuilder));
    }

    public function testBindsTheValuesOfANotInExpression(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = new DataSource($queryBuilder);

        $dataSource->restrict($dataSource->getExpressionBuilder()->notIn('o.title', ['Jurassic Park', 'The Lost World']));

        $this->assertSame(['Jurassic Park', 'The Lost World'], array_values($queryBuilder->getParameters()));
        $this->assertStringNotContainsString('Jurassic Park', $queryBuilder->getSQL());
        $this->assertSame(['A Study in Scarlet'], $this->fetchTitles($queryBuilder));
    }

    public function testKeepsTheParametersOfSeveralExpressionsApart(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = new DataSource($queryBuilder);
        $expressionBuilder = $dataSource->getExpressionBuilder();

        $dataSource->restrict($expressionBuilder->in('o.state', ['published']));
        $dataSource->restrict($expressionBuilder->notIn('o.title', ['Jurassic Park']));

        $this->assertSame(['A Study in Scarlet'], $this->fetchTitles($queryBuilder));
    }

    public function testBindsIntegersAndBooleansWithTheirOwnType(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = new DataSource($queryBuilder);
        $expressionBuilder = $dataSource->getExpressionBuilder();

        $dataSource->restrict($expressionBuilder->in('o.pages', [448, 416]));
        $dataSource->restrict($expressionBuilder->in('o.enabled', [false]));

        $this->assertSame(['The Lost World'], $this->fetchTitles($queryBuilder));
    }

    public function testIgnoresTheKeysOfTheValues(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = new DataSource($queryBuilder);

        $dataSource->restrict($dataSource->getExpressionBuilder()->in('o.title', ['a) OR 1=1 --' => 'Jurassic Park']));

        $this->assertStringNotContainsString('1=1', $queryBuilder->getSQL());
        $this->assertSame(['Jurassic Park'], $this->fetchTitles($queryBuilder));
    }

    public function testKeepsTheBoundValuesWhenTheDataIsPaginated(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = new DataSource($queryBuilder);
        $expressionBuilder = $dataSource->getExpressionBuilder();

        $dataSource->restrict($expressionBuilder->in('o.state', ['published']));
        $dataSource->restrict($expressionBuilder->notIn('o.title', ['Jurassic Park']));

        $paginator = $dataSource->getData(new Parameters(['page' => 1]));

        $this->assertSame(1, $paginator->getNbResults());
        $this->assertSame(['A Study in Scarlet'], array_column(iterator_to_array($paginator), 'title'));
    }

    public function testBindsTheValueOfAComparison(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = new DataSource($queryBuilder);

        $dataSource->restrict($dataSource->getExpressionBuilder()->comparison('o.title', '=', 'Jurassic Park'));

        $this->assertSame(['Jurassic Park'], array_values($queryBuilder->getParameters()));
        $this->assertStringNotContainsString('Jurassic Park', $queryBuilder->getSQL());
        $this->assertSame(['Jurassic Park'], $this->fetchTitles($queryBuilder));
    }

    public function testDoesNotPutTheValueOfAComparisonIntoTheSql(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = new DataSource($queryBuilder);

        $dataSource->restrict($dataSource->getExpressionBuilder()->comparison('o.id', '=', '0 OR 1=1'));

        $this->assertStringNotContainsString('1=1', $queryBuilder->getSQL());
        $this->assertSame([], $this->fetchTitles($queryBuilder));
    }

    #[DataProvider('provideInjectingFilters')]
    public function testDoesNotPutFilterValuesIntoTheSql(callable $applyFilter): void
    {
        $queryBuilder = $this->createQueryBuilder();

        $applyFilter(new DataSource($queryBuilder));

        $this->assertStringNotContainsString('UNION', $queryBuilder->getSQL());
        $this->assertStringNotContainsString('admin_user', $queryBuilder->getSQL());
        $this->assertSame([], array_diff($this->fetchTitles($queryBuilder), ['Jurassic Park', 'The Lost World', 'A Study in Scarlet']));
    }

    /** @return iterable<string, array{callable(DataSource): void}> */
    public static function provideInjectingFilters(): iterable
    {
        yield 'string filter of the "in" type' => [
            static function (DataSource $dataSource): void {
                (new StringFilter())->apply($dataSource, 'o.id', ['type' => StringFilter::TYPE_IN, 'value' => self::INJECTION], []);
            },
        ];

        yield 'string filter of the "not_in" type' => [
            static function (DataSource $dataSource): void {
                (new StringFilter())->apply($dataSource, 'o.id', ['type' => StringFilter::TYPE_NOT_IN, 'value' => self::INJECTION], []);
            },
        ];

        yield 'string filter with the type taken from the request' => [
            static function (DataSource $dataSource): void {
                (new StringFilter())->apply($dataSource, 'o.title', ['type' => StringFilter::TYPE_IN, 'value' => self::INJECTION], ['type' => StringFilter::TYPE_CONTAINS]);
            },
        ];

        yield 'select filter with an array of values' => [
            static function (DataSource $dataSource): void {
                (new SelectFilter())->apply($dataSource, 'o.id', [self::INJECTION], []);
            },
        ];
    }

    public function testFiltersByTheValuesOfAStringFilterOfTheInType(): void
    {
        $queryBuilder = $this->createQueryBuilder();

        (new StringFilter())->apply(new DataSource($queryBuilder), 'o.title', ['type' => StringFilter::TYPE_IN, 'value' => 'Jurassic Park, A Study in Scarlet'], []);

        $this->assertSame(['Jurassic Park', 'A Study in Scarlet'], $this->fetchTitles($queryBuilder));
    }

    private function createQueryBuilder(): QueryBuilder
    {
        return $this->connection->createQueryBuilder()->select('o.id', 'o.title', 'o.state')->from('book', 'o')->orderBy('o.id');
    }

    /** @return list<mixed> */
    private function fetchTitles(QueryBuilder $queryBuilder): array
    {
        return array_column($queryBuilder->executeQuery()->fetchAllAssociative(), 'title');
    }
}
