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

namespace Standalone\Tests;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\Test;
use Standalone\Entity\Book;
use Standalone\Kernel;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class BookTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        if (!Kernel::hasOptionalPackages()) {
            self::markTestSkipped('This test needs Doctrine and Twig.');
        }

        $this->client = self::createClient();
        /** @var EntityManagerInterface $entityManager */
        $entityManager = self::getContainer()->get('doctrine.orm.entity_manager');

        $schemaTool = new SchemaTool($entityManager);
        $schemaTool->dropDatabase();
        $schemaTool->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $entityManager->persist(new Book('Shining'));
        $entityManager->persist(new Book('Carrie'));
        $entityManager->flush();
    }

    #[Test]
    public function it_renders_a_grid(): void
    {
        self::assertSame(['Shining', 'Carrie'], $this->getTitles('/books'));
        self::assertSelectorExists('form[action="/books/1/delete"] input[name="_csrf_token"]');
    }

    #[Test]
    public function it_sorts_a_grid(): void
    {
        self::assertSame(['Carrie', 'Shining'], $this->getTitles('/books?sorting[title]=asc'));
    }

    #[Test]
    public function it_filters_a_grid(): void
    {
        self::assertSame(['Carrie'], $this->getTitles('/books?criteria[title][type]=contains&criteria[title][value]=arr'));
        self::assertInputValueSame('criteria[title][value]', 'arr');
    }

    /**
     * @return list<string>
     */
    private function getTitles(string $uri): array
    {
        $crawler = $this->client->request('GET', $uri);
        self::assertResponseIsSuccessful();

        return $crawler->filter('tbody tr td:first-child')->each(static fn ($cell): string => $cell->text());
    }
}
