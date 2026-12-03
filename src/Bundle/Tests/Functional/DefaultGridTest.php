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

namespace Sylius\Bundle\GridBundle\Tests\Functional;

use App\Story\AppStory;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class DefaultGridTest extends WebTestCase
{
    use Factories;
    use ResetDatabase;

    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = self::createClient();

        AppStory::load();
    }

    #[Test]
    public function it_renders_the_default_grid_of_an_entity_without_grid(): void
    {
        $this->client->request('GET', '/authors/default-grid');

        self::assertResponseIsSuccessful();
        $this->assertSame(['Name', 'Actions'], $this->client->getCrawler()->filter('th')->each(fn (Crawler $node): string => $node->text()));
        $this->assertCount(10, $this->getAuthorNames());
        $this->assertCount(10, $this->client->getCrawler()->filter('[data-test-action="update"]'));
        $this->assertCount(10, $this->client->getCrawler()->filter('[data-test-action="delete"]'));
    }

    #[Test]
    public function it_applies_the_mutators_of_the_default_grid(): void
    {
        $this->client->request('GET', '/authors/default-grid?limit=100');

        $names = $this->getAuthorNames();
        $sortedNames = $names;
        sort($sortedNames);

        $this->assertSame($sortedNames, $names);
    }

    #[Test]
    public function it_sorts_the_default_grid_by_its_fields(): void
    {
        $this->client->request('GET', '/authors/default-grid?limit=100&sorting[name]=desc');

        $names = $this->getAuthorNames();
        $sortedNames = $names;
        rsort($sortedNames);

        $this->assertSame($sortedNames, $names);
    }

    #[Test]
    public function it_filters_the_default_grid_with_the_search_filter(): void
    {
        $this->client->request('GET', '/authors/default-grid?criteria[search][value]=Crichton');

        $this->assertSame(['Michael Crichton'], $this->getAuthorNames());
    }

    /** @return string[] */
    private function getAuthorNames(): array
    {
        return $this->client->getCrawler()->filter('[data-test-name]')->each(fn (Crawler $node): string => $node->text());
    }
}
