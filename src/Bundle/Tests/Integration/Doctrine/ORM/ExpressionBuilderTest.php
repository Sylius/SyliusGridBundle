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

namespace Sylius\Bundle\GridBundle\Tests\Integration\Doctrine\ORM;

use App\Entity\Author;
use App\Entity\Book;
use App\Story\AppStory;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Sylius\Bundle\GridBundle\Doctrine\ORM\DataSource;
use Sylius\Component\Grid\Filter\StringFilter;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class ExpressionBuilderTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private const INJECTION = '1 MEMBER OF o.books OR 1 = 1 OR 1';

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->entityManager = self::getContainer()->get('doctrine.orm.entity_manager');

        AppStory::load();
    }

    public function testBindsTheValueOfAMemberOfExpression(): void
    {
        $book = $this->entityManager->getRepository(Book::class)->findOneBy(['title' => 'Jurassic Park']);
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = $this->createDataSource($queryBuilder);

        $dataSource->restrict($dataSource->getExpressionBuilder()->memberOf((string) $book->getId(), 'books'));

        $this->assertStringContainsString(':books MEMBER OF o.books', $queryBuilder->getDQL());
        $this->assertSame(['Michael Crichton'], $this->fetchNames($queryBuilder));
    }

    public function testDoesNotPutTheValueOfAMemberOfExpressionIntoTheDql(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = $this->createDataSource($queryBuilder);

        $dataSource->restrict($dataSource->getExpressionBuilder()->memberOf(self::INJECTION, 'books'));

        // The query is not executed, as a database with strict types refuses a value that is not an identifier.
        $this->assertStringNotContainsString('1 = 1', $queryBuilder->getDQL());
        $this->assertStringNotContainsString('1 = 1', $queryBuilder->getQuery()->getSQL());
        $this->assertSame(self::INJECTION, $queryBuilder->getParameter('books')?->getValue());
    }

    public function testDoesNotPutTheValueOfAStringFilterOfTheMemberOfTypeIntoTheDql(): void
    {
        $queryBuilder = $this->createQueryBuilder();

        (new StringFilter())->apply(
            $this->createDataSource($queryBuilder),
            'books',
            ['type' => StringFilter::TYPE_MEMBER_OF, 'value' => self::INJECTION],
            ['type' => StringFilter::TYPE_CONTAINS],
        );

        // The query is not executed, as a database with strict types refuses a value that is not an identifier.
        $this->assertStringNotContainsString('1 = 1', $queryBuilder->getDQL());
        $this->assertStringNotContainsString('1 = 1', $queryBuilder->getQuery()->getSQL());
        $this->assertSame(self::INJECTION, $queryBuilder->getParameter('books')?->getValue());
    }

    public function testBindsTheValueOfAComparison(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = $this->createDataSource($queryBuilder);

        $dataSource->restrict($dataSource->getExpressionBuilder()->comparison('o.name', '=', 'Michael Crichton'));

        $this->assertStringNotContainsString('Michael Crichton', $queryBuilder->getDQL());
        $this->assertSame(['Michael Crichton'], $this->fetchNames($queryBuilder));
    }

    public function testDoesNotPutTheValueOfAComparisonIntoTheDql(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = $this->createDataSource($queryBuilder);

        $dataSource->restrict($dataSource->getExpressionBuilder()->comparison('o.name', '=', "'x' OR 1 = 1"));

        $this->assertStringNotContainsString('1 = 1', $queryBuilder->getDQL());
        $this->assertSame([], $this->fetchNames($queryBuilder));
    }

    public function testKeepsTheParametersOfSeveralComparisonsOfAFieldApart(): void
    {
        $queryBuilder = $this->createQueryBuilder();
        $dataSource = $this->createDataSource($queryBuilder);
        $expressionBuilder = $dataSource->getExpressionBuilder();

        $dataSource->restrict($expressionBuilder->orX(
            $expressionBuilder->comparison('o.name', '=', 'Michael Crichton'),
            $expressionBuilder->comparison('o.name', '=', 'John Watson'),
        ));

        $this->assertSame(['John Watson', 'Michael Crichton'], $this->fetchNames($queryBuilder));
    }

    private function createQueryBuilder(): QueryBuilder
    {
        return $this->entityManager->createQueryBuilder()->select('o')->from(Author::class, 'o')->orderBy('o.name');
    }

    private function createDataSource(QueryBuilder $queryBuilder): DataSource
    {
        return new DataSource($queryBuilder, false, true);
    }

    /** @return list<mixed> */
    private function fetchNames(QueryBuilder $queryBuilder): array
    {
        return array_column($queryBuilder->getQuery()->getArrayResult(), 'name');
    }
}
