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

namespace Sylius\Bundle\GridBundle\Tests\Functional\Twig\Component;

use App\Entity\Author;
use App\Factory\AuthorFactory;
use App\Twig\FilterComponent;
use PHPUnit\Framework\Attributes\CoversClass;
use Sylius\Component\Grid\Twig\Component\ComponentWithFilterTrait;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

#[CoversClass(ComponentWithFilterTrait::class)]
final class ComponentWithFilterTraitTest extends KernelTestCase
{
    use InteractsWithLiveComponents;
    use Factories;
    use ResetDatabase;

    private const GRID_NAME = 'app_book_with_filter_components';

    protected function setUp(): void
    {
        parent::setUp();

        // Emulate a session
        $session = new Session(new MockArraySessionStorage());
        $session->start();

        $request = Request::create('/');
        $request->setSession($session);

        self::getContainer()->get('request_stack')->push($request);
    }

    public function testRender(): void
    {
        $component = $this->createLiveComponent(
            name: FilterComponent::class,
            data: [
                'gridName' => self::GRID_NAME,
                'filterName' => 'author',
            ],
        );

        $this->assertStringContainsString(<<<'HTML'
            <label for="criteria_author">author</label><select id="criteria_author" name="criteria[author]" data-model="value" data-action="live#action" data-live-action-param="onChange"><option value="">All</option></select>
            HTML, $component->render()->toString());
    }

    public function testResolveTheFilterWhoseFormOptionsCannotBeSerialized(): void
    {
        // The "query_builder" form option of the author filter is a closure, which sorts the authors by name
        AuthorFactory::new()->withName('Second by name')->create();
        AuthorFactory::new()->withName('First by name')->create();

        $component = $this->createLiveComponent(
            name: FilterComponent::class,
            data: [
                'gridName' => self::GRID_NAME,
                'filterName' => 'author',
            ],
        );

        $this->assertAuthorsAreSortedByName($component->render()->toString());

        // The component is dehydrated, then hydrated again with the filter definition resolved from the grid provider
        $component->call('onChange');

        $this->assertAuthorsAreSortedByName($component->render()->toString());
    }

    public function testEmitFilterChangedEvent(): void
    {
        $component = $this->createLiveComponent(
            name: FilterComponent::class,
            data: [
                'gridName' => self::GRID_NAME,
                'filterName' => 'author',
            ],
        );

        $component->call('onChange');

        $this->assertComponentEmitEvent($component, 'filterChanged');
    }

    public function testHydrateFormDataWithTheEntityFromCriteria(): void
    {
        $author = AuthorFactory::new()->withName('Arthur Conan Doyle')->create();

        $component = $this->createLiveComponent(
            name: FilterComponent::class,
            data: [
                'gridName' => self::GRID_NAME,
                'filterName' => 'author',
                'criteria' => ['author' => (string) $author->getId()],
            ],
        );

        $this->assertFormDataIsAuthor($component->component(), $author->getId());

        // Re-hydrating the component on a live action must still produce the entity as form data
        $component->call('onChange');

        $this->assertFormDataIsAuthor($component->component(), $author->getId());
        $this->assertComponentEmitEvent($component, 'filterChanged')
            ->withData(['newCriteria' => ['author' => (string) $author->getId()]])
        ;
    }

    public function testInitializeValueFromCriteria(): void
    {
        $component = $this->createLiveComponent(
            name: FilterComponent::class,
            data: [
                'gridName' => self::GRID_NAME,
                'filterName' => 'state',
                'criteria' => ['state' => 'published'],
            ],
        );

        $component->call('onChange');

        $this->assertComponentEmitEvent($component, 'filterChanged')
            ->withData(['newCriteria' => ['state' => 'published']])
        ;
    }

    public function testResetValueWhenFiltersAreReset(): void
    {
        $component = $this->createLiveComponent(
            name: FilterComponent::class,
            data: [
                'gridName' => self::GRID_NAME,
                'filterName' => 'state',
                'criteria' => ['state' => 'published'],
            ],
        );

        $component->emit('filtersReset');
        $component->call('onChange');

        $this->assertComponentEmitEvent($component, 'filterChanged')
            ->withData(['newCriteria' => ['state' => null]])
        ;
    }

    public function testSynchronizeValueWithTheDefaultCriteriaWhenFiltersAreReset(): void
    {
        $component = $this->createLiveComponent(
            name: FilterComponent::class,
            data: [
                'gridName' => self::GRID_NAME,
                'filterName' => 'state',
                'criteria' => ['state' => 'unpublished'],
            ],
        );

        // The grid gives its criteria once reset, which contain the default criterion of the filter
        $component->emit('filtersReset', ['criteria' => ['state' => 'published']]);
        $component->call('onChange');

        $this->assertComponentEmitEvent($component, 'filterChanged')
            ->withData(['newCriteria' => ['state' => 'published']])
        ;
    }

    public function testSynchronizeValueWhenCriteriaAreChangedByTheGrid(): void
    {
        $component = $this->createLiveComponent(
            name: FilterComponent::class,
            data: [
                'gridName' => self::GRID_NAME,
                'filterName' => 'state',
                'criteria' => ['state' => 'published'],
            ],
        );

        $component->emit('criteriaChanged', ['criteria' => ['state' => 'unpublished']]);
        $component->call('onChange');

        $this->assertComponentEmitEvent($component, 'filterChanged')
            ->withData(['newCriteria' => ['state' => 'unpublished']])
        ;
    }

    private function assertAuthorsAreSortedByName(string $html): void
    {
        $this->assertMatchesRegularExpression('#<option value="">All</option><option value="\d+">First by name</option><option value="\d+">Second by name</option>#', $html);
    }

    private function assertFormDataIsAuthor(object $component, mixed $authorId): void
    {
        $this->assertInstanceOf(FilterComponent::class, $component);

        $data = $component->getFormView()->vars['data'];

        $this->assertInstanceOf(Author::class, $data);
        $this->assertSame($authorId, $data->getId());
    }
}
