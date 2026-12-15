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
use App\Story\AppStory;
use App\Twig\AmericanBookGridComponent;
use App\Twig\BookGridComponent;
use App\Twig\BookGridWithDefaultFiltersComponent;
use App\Twig\FilterComponent;
use PHPUnit\Framework\Attributes\CoversClass;
use Sylius\Component\Grid\Twig\Component\ComponentWithGridTrait;
use Sylius\Component\Grid\View\VariablesAwareGridViewInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\UX\LiveComponent\Exception\HydrationException;
use Symfony\UX\LiveComponent\Test\InteractsWithLiveComponents;
use Symfony\UX\LiveComponent\Test\TestLiveComponent;
use Symfony\UX\TwigComponent\ComponentFactory;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

#[CoversClass(ComponentWithGridTrait::class)]
final class ComponentWithGridTraitTest extends KernelTestCase
{
    use InteractsWithLiveComponents;
    use Factories;
    use ResetDatabase;

    private const FIRST_PAGE_BOOK_TITLE = 'A STUDY IN SCARLET';

    private const ANOTHER_BOOK_TITLE_ON_FIRST_PAGE = 'BOOK 1';

    private const SECOND_PAGE_BOOK_TITLE = 'BOOK 17';

    private const THIRD_PAGE_BOOK_TITLE = 'BOOK 26';

    private const LAST_PAGE_BOOK_TITLE = 'THE LOST WORLD';

    protected function setUp(): void
    {
        AppStory::load();
    }

    public function testRender(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
        );

        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());
    }

    public function testLoadWithCriteria(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['criteria' => ['title' => ['value' => 'Jurassic']]],
        );

        $html = $component->render()->toString();

        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
    }

    public function testChangeCriteria(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['page' => 2],
        );

        $component->call('changeCriteria', ['criteria' => ['title' => ['value' => 'Jurassic']]]);

        $html = $component->render()->toString();

        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
    }

    public function testChangeCriteriaNotifiesFilters(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['criteria' => ['title' => ['value' => 'Jurassic']]],
        );

        $component->call('changeCriteria', ['criteria' => ['title' => ['value' => 'Lord']]]);

        $this->assertComponentEmitEvent($component, 'criteriaChanged')
            ->withData(['criteria' => ['title' => ['value' => 'Lord']]])
        ;
    }

    public function testLoadWithSorting(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['sorting' => ['title' => 'desc']],
        );

        $this->assertStringContainsString(self::LAST_PAGE_BOOK_TITLE, $component->render()->toString());
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());
    }

    public function testChangeSorting(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
        );

        $component->call('changeSorting', ['sorting' => ['title' => 'desc']]);

        $this->assertStringContainsString(self::LAST_PAGE_BOOK_TITLE, $component->render()->toString());
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());
    }

    public function testChangeSortingFromAnotherPageThanTheFirstOne(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['page' => 2],
        );

        $component->call('changeSorting', ['sorting' => ['title' => 'desc']]);

        $this->assertSame(1, $component->component()->page);
        $this->assertStringContainsString(self::LAST_PAGE_BOOK_TITLE, $component->render()->toString());
    }

    public function testLoadWithAPageLimit(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['limit' => 1],
        );

        $html = $component->render()->toString();

        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
        $this->assertStringNotContainsString(self::ANOTHER_BOOK_TITLE_ON_FIRST_PAGE, $html);
    }

    public function testChangePageLimit(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
        );

        $component->call('changeLimit', ['limit' => 1]);

        $html = $component->render()->toString();

        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
        $this->assertStringNotContainsString(self::ANOTHER_BOOK_TITLE_ON_FIRST_PAGE, $html);
    }

    public function testLoadWithAPageLimitGreaterThanTheGridLimits(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['limit' => 1000],
        );

        $html = $component->render()->toString();

        // The limit is clamped to the greatest grid limit (15)
        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
        $this->assertStringContainsString(self::SECOND_PAGE_BOOK_TITLE, $html);
        $this->assertStringNotContainsString(self::THIRD_PAGE_BOOK_TITLE, $html);
        $this->assertStringNotContainsString(self::LAST_PAGE_BOOK_TITLE, $html);
    }

    public function testLoadWithAnInvalidPageLimit(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['limit' => -1],
        );

        $html = $component->render()->toString();

        // The first grid limit (10) is used
        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
        $this->assertStringNotContainsString(self::SECOND_PAGE_BOOK_TITLE, $html);
    }

    public function testLoadWithInvalidSorting(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['sorting' => ['unknown' => 'desc', 'title' => 'sideways']],
        );

        $html = $component->render()->toString();

        // The default sorting is applied
        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
        $this->assertStringNotContainsString(self::LAST_PAGE_BOOK_TITLE, $html);
    }

    public function testChangeSortingWithAnInvalidField(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
        );

        $component->call('changeSorting', ['sorting' => ['unknown' => 'desc', 'title' => 'DESC']]);

        $html = $component->render()->toString();

        $this->assertStringContainsString(self::LAST_PAGE_BOOK_TITLE, $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
    }

    public function testLoadWithAnInvalidPage(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['page' => -2],
        );

        $html = $component->render()->toString();

        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
        $this->assertStringNotContainsString(self::SECOND_PAGE_BOOK_TITLE, $html);
    }

    public function testCallNextPageWhenCurrentPageIsInvalid(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['page' => -2],
        );

        $component->call('nextPage');
        $this->assertCurrentPage($component, 2);
        $this->assertStringContainsString(self::SECOND_PAGE_BOOK_TITLE, $component->render()->toString());
    }

    public function testLoadWithASpecificPage(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['page' => 2],
        );

        $html = $component->render()->toString();

        $this->assertCurrentPage($component, 2);

        $this->assertStringContainsString(self::SECOND_PAGE_BOOK_TITLE, $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
    }

    public function testChangePage(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
        );

        $component->call('changePage', ['page' => 2]);
        $this->assertCurrentPage($component, 2);
        $this->assertStringContainsString(self::SECOND_PAGE_BOOK_TITLE, $component->render()->toString());

        $component->call('changePage', ['page' => 3]);
        $this->assertCurrentPage($component, 3);
        $this->assertStringContainsString(self::THIRD_PAGE_BOOK_TITLE, $component->render()->toString());
    }

    public function testCallPreviousPage(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['page' => '3'],
        );

        $component->call('previousPage');
        $this->assertCurrentPage($component, 2);
        $this->assertStringContainsString(self::SECOND_PAGE_BOOK_TITLE, $component->render()->toString());

        $component->call('previousPage');
        $this->assertCurrentPage($component, 1);
        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());
    }

    public function testCallPreviousPageWhenCurrentPageIsNull(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['page' => null],
        );

        $component->call('previousPage');
        $this->assertCurrentPage($component, 1);
        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());
    }

    public function testCallNextPage(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
        );

        $component->call('nextPage');
        $this->assertCurrentPage($component, 2);
        $this->assertStringContainsString(self::SECOND_PAGE_BOOK_TITLE, $component->render()->toString());

        $component->call('nextPage');
        $this->assertCurrentPage($component, 3);
        $this->assertStringContainsString(self::THIRD_PAGE_BOOK_TITLE, $component->render()->toString());
    }

    public function testResetFilters(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['criteria' => ['title' => ['value' => 'Jurassic']]],
        );

        $component->call('resetFilters');

        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());
        $this->assertCurrentPage($component, 1);

        $this->assertComponentEmitEvent($component, 'filtersReset');
    }

    public function testFilterChangedResetsPageToFirstPage(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['page' => 3],
        );

        $component->call('filterChanged', ['newCriteria' => ['title' => ['value' => 'Jurassic']]]);

        $this->assertCurrentPage($component, 1);
    }

    public function testFilterChangedDoesNotNotifyFilters(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
        );

        $component->call('filterChanged', ['newCriteria' => ['title' => ['value' => 'Jurassic']]]);

        $this->assertComponentNotEmitEvent($component, 'criteriaChanged');
    }

    public function testSeveralFilterComponentsOnTheSameGrid(): void
    {
        $this->emulateSession();

        /** @var Author $michaelCrichton */
        $michaelCrichton = AuthorFactory::repository()->findOneBy(['name' => 'Michael Crichton']);
        $michaelCrichtonId = (string) $michaelCrichton->getId();

        $grid = $this->createLiveComponent(name: BookGridComponent::class);
        $authorFilterComponent = $this->createLiveComponent(
            name: FilterComponent::class,
            data: $this->getFilterComponentData('author'),
        );
        $stateFilterComponent = $this->createLiveComponent(
            name: FilterComponent::class,
            data: $this->getFilterComponentData('state'),
        );

        // The author filter is changed: the grid applies it without echoing it back to the filters
        $authorFilterComponent->set('value', $michaelCrichtonId);
        $authorFilterComponent->call('onChange');
        $this->assertComponentEmitEvent($authorFilterComponent, 'filterChanged')
            ->withData(['newCriteria' => ['author' => $michaelCrichtonId]])
        ;

        $grid->call('filterChanged', ['newCriteria' => ['author' => $michaelCrichtonId]]);
        $this->assertComponentNotEmitEvent($grid, 'criteriaChanged');

        // The state filter is changed: the criteria of the author filter are kept
        $stateFilterComponent->set('value', 'published');
        $stateFilterComponent->call('onChange');
        $this->assertComponentEmitEvent($stateFilterComponent, 'filterChanged')
            ->withData(['newCriteria' => ['state' => 'published']])
        ;

        $grid->call('filterChanged', ['newCriteria' => ['state' => 'published']]);
        $this->assertComponentNotEmitEvent($grid, 'criteriaChanged');

        $html = $grid->render()->toString();
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringNotContainsString('THE LOST WORLD', $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);

        // The state filter is removed from the grid: every filter is notified and only the state filter is cleared
        $criteria = ['author' => $michaelCrichtonId];
        $grid->call('changeCriteria', ['criteria' => $criteria]);
        $this->assertComponentEmitEvent($grid, 'criteriaChanged')->withData(['criteria' => $criteria]);

        $stateFilterComponent->emit('criteriaChanged', ['criteria' => $criteria]);
        $stateFilterComponent->call('onChange');
        $this->assertComponentEmitEvent($stateFilterComponent, 'filterChanged')
            ->withData(['newCriteria' => ['state' => null]])
        ;

        $authorFilterComponent->emit('criteriaChanged', ['criteria' => $criteria]);
        $authorFilterComponent->call('onChange');
        $this->assertComponentEmitEvent($authorFilterComponent, 'filterChanged')
            ->withData(['newCriteria' => ['author' => $michaelCrichtonId]])
        ;

        $html = $grid->render()->toString();
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringContainsString('THE LOST WORLD', $html);
    }

    public function testCriteriaAreInitializedWithTheEmptyValuesOfTheFiltersForm(): void
    {
        /** @var BookGridComponent $bookGrid */
        $bookGrid = $this->createLiveComponent(name: BookGridComponent::class)->component();

        // The type of the string filters is a select without placeholder: it starts with its first choice, as displayed
        $this->assertSame(['type' => 'contains', 'value' => ''], $bookGrid->criteria['title']);
        $this->assertSame(['type' => 'contains', 'value' => ''], $bookGrid->criteria['currencyCode']);
        $this->assertSame([], $bookGrid->criteria['author']);
        $this->assertSame([], $bookGrid->criteria['state']);
        $this->assertFalse($bookGrid->hasActiveCriteria());
    }

    public function testInitialValuesOfTheFiltersFormDoNotFilterTheGrid(): void
    {
        $component = $this->createLiveComponent(name: BookGridComponent::class);

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        // The nationality filter is a select without placeholder: it displays its first choice, which is not applied until it is set
        $this->assertSame('', $bookGrid->criteria['nationality']);
        $this->assertSame([], $bookGrid->getGridConfig()['criteria']);
        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());

        $bookGrid->criteria['title']['value'] = 'Jurassic';

        $this->assertSame(['title' => ['type' => 'contains', 'value' => 'Jurassic']], $bookGrid->getGridConfig()['criteria']);
    }

    public function testCriteriaAreNotInitializedWithoutTheServicesOfTheFiltersForm(): void
    {
        // Not autowired: the form factory and the filter form type registry are not set
        $bookGrid = new BookGridComponent();

        $bookGrid->initializeCriteria();

        $this->assertNull($bookGrid->criteria);
        $this->assertFalse($bookGrid->hasActiveCriteria());

        $bookGrid->criteria = ['title' => ['value' => 'Jurassic'], 'author' => null];

        $this->assertTrue($bookGrid->hasActiveCriteria());
        $this->assertSame(['title' => ['value' => 'Jurassic']], $bookGrid->getGridConfig()['criteria']);
    }

    public function testScalarCriterionIsTheValueOfAStringFilter(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['criteria' => ['title' => 'Jurassic']],
        );

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertSame(['type' => 'contains', 'value' => 'Jurassic'], $bookGrid->criteria['title']);

        $html = $component->render()->toString();
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
    }

    public function testMalformedCriteriaAreIgnored(): void
    {
        /** @var BookGridComponent $bookGrid */
        $bookGrid = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['criteria' => ['title' => ['value' => ['Jurassic'], 'type' => ['equal']]]],
        )->component();

        $this->assertSame(['type' => 'contains', 'value' => ''], $bookGrid->criteria['title']);
        $this->assertFalse($bookGrid->hasActiveCriteria());
    }

    public function testDefaultCriteriaApplyUntilCriteriaAreGiven(): void
    {
        $component = $this->createLiveComponent(name: BookGridWithDefaultFiltersComponent::class);

        /** @var BookGridWithDefaultFiltersComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertSame(['type' => 'contains', 'value' => 'Jurassic'], $bookGrid->criteria['title']);
        $this->assertTrue($bookGrid->hasActiveCriteria());
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());

        // The default criterion is cleared: it does not apply again
        $component->call('changeCriteria', ['criteria' => []]);

        /** @var BookGridWithDefaultFiltersComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertFalse($bookGrid->hasActiveCriteria());
        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());

        // The filters are reset: the default criterion applies again
        $component->call('resetFilters');

        /** @var BookGridWithDefaultFiltersComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertSame(['type' => 'contains', 'value' => 'Jurassic'], $bookGrid->criteria['title']);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());
    }

    public function testDefaultFalseCriterionApplies(): void
    {
        /** @var BookGridWithDefaultFiltersComponent $bookGrid */
        $bookGrid = $this->createLiveComponent(name: BookGridWithDefaultFiltersComponent::class)->component();

        $this->assertFalse($bookGrid->criteria['publishedAt']);
        $this->assertFalse($bookGrid->getGridConfig()['criteria']['publishedAt']);
    }

    public function testFirstChoiceOfASelectWithoutPlaceholderAppliesWhenItIsSet(): void
    {
        // The "No" choice of the exists filter is its first choice, displayed by default
        $component = $this->createLiveComponent(
            name: BookGridWithDefaultFiltersComponent::class,
            data: ['criteria' => ['publishedAt' => '0']],
        );

        /** @var BookGridWithDefaultFiltersComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertTrue($bookGrid->hasActiveCriteria());
        $this->assertSame(['publishedAt' => '0'], $bookGrid->getGridConfig()['criteria']);
        $this->assertStringContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());

        // No book has a publication date
        $component = $this->createLiveComponent(
            name: BookGridWithDefaultFiltersComponent::class,
            data: ['criteria' => ['publishedAt' => '1']],
        );

        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $component->render()->toString());
    }

    public function testCheckboxCheckedByDefaultAppliesWhenItIsSet(): void
    {
        /** @var BookGridWithDefaultFiltersComponent $bookGrid */
        $bookGrid = $this->createLiveComponent(name: BookGridWithDefaultFiltersComponent::class)->component();

        // The checkbox is displayed checked, but is not applied until it is set
        $this->assertNull($bookGrid->criteria['published']);
        $this->assertArrayNotHasKey('published', $bookGrid->getGridConfig()['criteria']);

        /** @var BookGridWithDefaultFiltersComponent $bookGrid */
        $bookGrid = $this->createLiveComponent(
            name: BookGridWithDefaultFiltersComponent::class,
            data: ['criteria' => ['published' => true]],
        )->component();

        $this->assertSame(['published' => true], $bookGrid->getGridConfig()['criteria']);
    }

    public function testCriteriaPassedWhenMountingAreKept(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['criteria' => ['title' => ['value' => 'Jurassic']]],
        );

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertSame(['type' => 'contains', 'value' => 'Jurassic'], $bookGrid->criteria['title']);
        $this->assertTrue($bookGrid->hasActiveCriteria());
        $this->assertStringContainsString('JURASSIC PARK', $component->render()->toString());
    }

    public function testCriteriaAreActiveWhenTheyDifferFromTheInitialValues(): void
    {
        /** @var BookGridComponent $bookGrid */
        $bookGrid = $this->createLiveComponent(name: BookGridComponent::class)->component();

        $bookGrid->criteria['title'] = ['type' => 'empty', 'value' => ''];

        $this->assertTrue($bookGrid->hasActiveCriteria());

        $bookGrid->criteria['title'] = ['type' => 'contains', 'value' => ''];
        $bookGrid->criteria['state'] = ['published'];

        $this->assertTrue($bookGrid->hasActiveCriteria());
    }

    public function testApplyFiltersGoesBackToTheFirstPage(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['page' => 2],
        );

        $component->set('criteria.title.value', 'Jurassic');
        $component->call('applyFilters');

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertSame(1, $bookGrid->page);
        $this->assertStringContainsString('JURASSIC PARK', $component->render()->toString());
    }

    public function testFilterComponentOnAGridWithAFiltersForm(): void
    {
        $this->emulateSession();

        $michaelCrichtonId = $this->getMichaelCrichtonId();

        $grid = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['page' => 2],
        );
        $authorFilterComponent = $this->createLiveComponent(
            name: FilterComponent::class,
            data: $this->getFilterComponentData('author'),
        );

        $authorFilterComponent->set('value', $michaelCrichtonId);
        $authorFilterComponent->call('onChange');
        $this->assertComponentEmitEvent($authorFilterComponent, 'filterChanged')
            ->withData(['newCriteria' => ['author' => $michaelCrichtonId]])
        ;

        $grid->call('filterChanged', ['newCriteria' => ['author' => $michaelCrichtonId]]);

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $grid->component();

        // The criteria of the filters form are kept
        $this->assertSame($michaelCrichtonId, $bookGrid->criteria['author']);
        $this->assertSame(['type' => 'contains', 'value' => ''], $bookGrid->criteria['title']);
        $this->assertSame(1, $bookGrid->page);
        $this->assertTrue($bookGrid->hasActiveCriteria());

        $html = $grid->render()->toString();
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringContainsString('THE LOST WORLD', $html);
        $this->assertStringNotContainsString('A STUDY IN SCARLET', $html);
    }

    public function testFilterComponentIsInitializedWithTheCriteriaOfAGridWithAFiltersForm(): void
    {
        $this->emulateSession();

        $michaelCrichtonId = $this->getMichaelCrichtonId();

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['criteria' => ['author' => $michaelCrichtonId]],
        )->component();

        $authorFilterComponent = $this->createLiveComponent(
            name: FilterComponent::class,
            data: [...$this->getFilterComponentData('author'), 'criteria' => $bookGrid->criteria],
        );

        /** @var FilterComponent $authorFilter */
        $authorFilter = $authorFilterComponent->component();

        $this->assertSame($michaelCrichtonId, $authorFilter->value);
    }

    public function testResetFiltersWithAFilterComponentOnAGridWithAFiltersForm(): void
    {
        $this->emulateSession();

        $michaelCrichtonId = $this->getMichaelCrichtonId();

        $grid = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['criteria' => ['author' => $michaelCrichtonId]],
        );
        $authorFilterComponent = $this->createLiveComponent(
            name: FilterComponent::class,
            data: [...$this->getFilterComponentData('author'), 'criteria' => ['author' => $michaelCrichtonId]],
        );

        $grid->call('resetFilters');
        $this->assertComponentEmitEvent($grid, 'filtersReset');

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $grid->component();

        // The criteria are back to the empty values of the filters form
        $this->assertSame([], $bookGrid->criteria['author']);
        $this->assertFalse($bookGrid->hasActiveCriteria());

        $authorFilterComponent->emit('filtersReset');

        /** @var FilterComponent $authorFilter */
        $authorFilter = $authorFilterComponent->component();

        $this->assertNull($authorFilter->value);
    }

    public function testResetFiltersSynchronizesTheFilterComponentsWithTheDefaultCriteria(): void
    {
        $this->emulateSession();

        $grid = $this->createLiveComponent(
            name: BookGridWithDefaultFiltersComponent::class,
            data: ['criteria' => ['title' => ['value' => 'Lost World']]],
        );
        $titleFilterComponent = $this->createLiveComponent(
            name: FilterComponent::class,
            data: ['gridName' => 'app_book', 'filterName' => 'title', 'criteria' => ['title' => ['value' => 'Lost World']]],
        );

        $grid->call('resetFilters');

        /** @var BookGridWithDefaultFiltersComponent $bookGrid */
        $bookGrid = $grid->component();

        // The default criterion of the title filter applies again
        $this->assertSame(['type' => 'contains', 'value' => 'Jurassic'], $bookGrid->criteria['title']);
        $this->assertComponentEmitEvent($grid, 'filtersReset')
            ->withData(['criteria' => $bookGrid->criteria])
        ;

        $titleFilterComponent->emit('filtersReset', ['criteria' => $bookGrid->criteria]);

        /** @var FilterComponent $titleFilter */
        $titleFilter = $titleFilterComponent->component();

        // The title filter displays the default criterion the grid is filtered by
        $this->assertSame(['type' => 'contains', 'value' => 'Jurassic'], $titleFilter->value);
    }

    public function testAllFiltersAreRenderedWithoutFixedCriteria(): void
    {
        $component = $this->createLiveComponent(name: BookGridComponent::class);

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertSame(['title', 'author', 'nationality', 'currencyCode', 'state'], array_keys($bookGrid->getFilters()));
        $this->assertStringContainsString('name="criteria[author][]"', $component->render()->toString());
    }

    public function testFixedCriteriaApplyWithoutRenderingTheirFilters(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['fixedCriteria' => ['author' => [$this->getMichaelCrichtonId()]]],
        );

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        // The fixed filter is still enabled in the grid, but it is not part of the filters form
        $this->assertSame(['title', 'nationality', 'currencyCode', 'state'], array_keys($bookGrid->getFilters()));
        $this->assertArrayNotHasKey('author', $bookGrid->criteria);
        $this->assertFalse($bookGrid->hasActiveCriteria());

        $html = $component->render()->toString();
        $this->assertStringNotContainsString('name="criteria[author][]"', $html);
        $this->assertStringContainsString('name="criteria[title][value]"', $html);
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringContainsString('THE LOST WORLD', $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
    }

    public function testFixedCriteriaCannotBeReplacedByTheCriteria(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: [
                'criteria' => ['author' => [$this->getJohnWatsonId()]],
                'fixedCriteria' => ['author' => [$this->getMichaelCrichtonId()]],
            ],
        );

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertArrayNotHasKey('author', $bookGrid->criteria);
        $this->assertStringContainsString('JURASSIC PARK', $component->render()->toString());

        $component->call('changeCriteria', ['criteria' => ['author' => [$this->getJohnWatsonId()]]]);

        $html = $component->render()->toString();
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
    }

    public function testFixedCriteriaAreKeptWhenChangingTheFiltersTheSortingAndThePage(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['fixedCriteria' => ['author' => [$this->getMichaelCrichtonId()]]],
        );

        $component->set('criteria.title.value', 'Jurassic');
        $component->call('applyFilters');

        $html = $component->render()->toString();
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringNotContainsString('THE LOST WORLD', $html);

        $component->set('criteria.title.value', '');
        $component->call('applyFilters');
        $component->call('changeSorting', ['sorting' => ['title' => 'desc']]);
        $component->call('changeLimit', ['limit' => 1]);

        $html = $component->render()->toString();
        $this->assertStringContainsString('THE LOST WORLD', $html);
        $this->assertStringNotContainsString('JURASSIC PARK', $html);

        $component->call('nextPage');

        $html = $component->render()->toString();
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringNotContainsString('THE LOST WORLD', $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
    }

    public function testResetFiltersKeepsTheFixedCriteria(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: [
                'criteria' => ['title' => ['value' => 'Jurassic']],
                'fixedCriteria' => ['author' => [$this->getMichaelCrichtonId()]],
            ],
        );

        $component->call('resetFilters');

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertSame(['type' => 'contains', 'value' => ''], $bookGrid->criteria['title']);
        $this->assertArrayNotHasKey('author', $bookGrid->criteria);

        $html = $component->render()->toString();
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringContainsString('THE LOST WORLD', $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
    }

    public function testDefaultCriteriaOfTheOtherFiltersApplyWithFixedCriteria(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridWithDefaultFiltersComponent::class,
            data: ['fixedCriteria' => ['author' => [$this->getMichaelCrichtonId()]]],
        );

        $html = $component->render()->toString();
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringNotContainsString('THE LOST WORLD', $html);

        $component->call('resetFilters');

        $html = $component->render()->toString();
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringNotContainsString('THE LOST WORLD', $html);
    }

    public function testFixedCriteriaReplaceTheDefaultCriteriaOfTheirFilters(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridWithDefaultFiltersComponent::class,
            data: ['fixedCriteria' => ['title' => ['value' => 'Lost']]],
        );

        /** @var BookGridWithDefaultFiltersComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertArrayNotHasKey('title', $bookGrid->criteria);

        $html = $component->render()->toString();
        $this->assertStringContainsString('THE LOST WORLD', $html);
        $this->assertStringNotContainsString('JURASSIC PARK', $html);
    }

    public function testAllEnabledFieldsAreRenderedWithoutHiddenFields(): void
    {
        $component = $this->createLiveComponent(name: BookGridComponent::class);

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertSame(['title', 'nationality', 'currency', 'author'], array_keys($bookGrid->getFields()));

        $crawler = $component->render()->crawler();
        $this->assertCount(1, $crawler->filter('th.sylius-table-column-author'));
        $this->assertCount(10, $crawler->filter('td[data-test-author]'));
    }

    public function testHiddenFieldsAreNotRendered(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['hiddenFields' => ['author']],
        );

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        // The hidden field is still enabled in the grid, but it is not part of the fields to render
        $this->assertTrue($bookGrid->getGridView()->getDefinition()->getField('author')->isEnabled());
        $this->assertSame(['title', 'nationality', 'currency'], array_keys($bookGrid->getFields()));

        $crawler = $component->render()->crawler();
        $this->assertCount(0, $crawler->filter('th.sylius-table-column-author'));
        $this->assertCount(0, $crawler->filter('td[data-test-author]'));
        $this->assertCount(1, $crawler->filter('th.sylius-table-column-title'));
        $this->assertCount(10, $crawler->filter('td[data-test-title]'));
    }

    public function testSortingOnHiddenFieldsIsIgnored(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['hiddenFields' => ['author']],
        );

        $component->call('changeSorting', ['sorting' => ['author' => 'desc']]);

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        // Without any other sorting, the default sorting of the grid applies
        $this->assertFalse($bookGrid->getGridView()->getParameters()->has('sorting'));
        $this->assertSame(self::FIRST_PAGE_BOOK_TITLE, $component->render()->crawler()->filter('td[data-test-title]')->first()->text());

        $component->call('changeSorting', ['sorting' => ['author' => 'desc', 'title' => 'desc']]);

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();

        $this->assertSame(['title' => 'desc'], $bookGrid->getGridView()->getParameters()->get('sorting'));
        $this->assertSame(self::LAST_PAGE_BOOK_TITLE, $component->render()->crawler()->filter('td[data-test-title]')->first()->text());
    }

    public function testHiddenFieldsAreNeitherWritableNorPartOfTheUrl(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['hiddenFields' => ['author']],
        );

        $this->assertSame(
            ['page' => ['name' => 'page'], 'criteria' => ['name' => 'criteria'], 'sorting' => ['name' => 'sorting'], 'limit' => ['name' => 'limit']],
            $this->getQueryMapping($component),
        );

        $this->expectException(HydrationException::class);
        $this->expectExceptionMessage('The model "hiddenFields" was sent for update, but it is not writable.');

        $component->set('hiddenFields', []);
    }

    public function testUrlParametersAreNamedAfterTheProps(): void
    {
        $component = $this->createLiveComponent(name: BookGridComponent::class);

        $this->assertSame(
            ['page' => ['name' => 'page'], 'criteria' => ['name' => 'criteria'], 'sorting' => ['name' => 'sorting'], 'limit' => ['name' => 'limit']],
            $this->getQueryMapping($component),
        );
    }

    public function testUrlParametersArePrefixed(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['urlPrefix' => 'related'],
        );

        $this->assertSame(
            ['page' => ['name' => 'related_page'], 'criteria' => ['name' => 'related_criteria'], 'sorting' => ['name' => 'related_sorting'], 'limit' => ['name' => 'related_limit']],
            $this->getQueryMapping($component),
        );
    }

    public function testGridsOfTheSamePageReadTheirOwnUrlParameters(): void
    {
        $query = [
            'criteria' => ['title' => ['value' => 'Scarlet']],
            'page' => '2',
            'related_criteria' => ['title' => ['value' => 'Jurassic']],
            'related_sorting' => ['title' => 'desc'],
        ];

        $bookGrid = $this->mountBookGridOnRequest(new Request($query));
        $relatedBookGrid = $this->mountBookGridOnRequest(new Request($query), ['urlPrefix' => 'related']);

        $this->assertSame('Scarlet', $bookGrid->criteria['title']['value']);
        $this->assertSame(2, $bookGrid->page);
        $this->assertNull($bookGrid->sorting);

        $this->assertSame('Jurassic', $relatedBookGrid->criteria['title']['value']);
        $this->assertNull($relatedBookGrid->page);
        $this->assertSame(['title' => 'desc'], $relatedBookGrid->sorting);
    }

    public function testGridNotSyncedWithTheUrl(): void
    {
        $bookGrid = $this->mountBookGridOnRequest(
            new Request(['criteria' => ['title' => ['value' => 'Scarlet']], 'page' => '2', 'limit' => '25']),
            ['syncWithUrl' => false, 'criteria' => ['title' => ['value' => 'Jurassic']]],
        );

        // The URL is not read, the criteria given when mounting still apply
        $this->assertSame('Jurassic', $bookGrid->criteria['title']['value']);
        $this->assertNull($bookGrid->page);
        $this->assertNull($bookGrid->limit);

        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['syncWithUrl' => false, 'urlPrefix' => 'related'],
        );

        // Nor written
        $this->assertSame([], $this->getQueryMapping($component));

        // The grid is still reactive
        $component->call('changeCriteria', ['criteria' => ['title' => ['value' => 'Jurassic']]]);
        $component->call('changeSorting', ['sorting' => ['title' => 'desc']]);

        $html = $component->render()->toString();
        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
    }

    /**
     * @return array<string, array{name: string}>
     */
    private function getQueryMapping(TestLiveComponent $component): array
    {
        $crawler = $component->render()->crawler()->filter('[data-controller="live"]');
        $queryMapping = $crawler->attr('data-live-query-mapping-value');

        return null === $queryMapping ? [] : json_decode($queryMapping, true, flags: \JSON_THROW_ON_ERROR);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function mountBookGridOnRequest(Request $request, array $data = []): BookGridComponent
    {
        /** @var RequestStack $requestStack */
        $requestStack = static::getContainer()->get('request_stack');
        $requestStack->push($request);

        /** @var ComponentFactory $componentFactory */
        $componentFactory = static::getContainer()->get('ux.twig_component.component_factory');

        try {
            /** @var BookGridComponent $bookGrid */
            $bookGrid = $componentFactory->create(BookGridComponent::class, $data)->getComponent();
        } finally {
            $requestStack->pop();
        }

        return $bookGrid;
    }

    private function emulateSession(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $session->start();

        $request = Request::create('/');
        $request->setSession($session);

        self::getContainer()->get('request_stack')->push($request);
    }

    private function assertCurrentPage(TestLiveComponent $component, int $expectedPage): void
    {
        $this->assertStringContainsString('Current page: ' . $expectedPage, $component->render()->toString());
    }

    private function assertCurrentLimit(TestLiveComponent $component, int $expectedLimit): void
    {
        $this->assertStringContainsString('Current limit: ' . $expectedLimit, $component->render()->toString());
    }

    public function testGridViewHasTheGridVariables(): void
    {
        $component = $this->createLiveComponent(
            name: BookGridComponent::class,
            data: ['gridVariables' => ['authorId' => 42]],
        );

        $component->render();

        /** @var BookGridComponent $bookGrid */
        $bookGrid = $component->component();
        $gridView = $bookGrid->getGridView();

        $this->assertInstanceOf(VariablesAwareGridViewInterface::class, $gridView);
        $this->assertSame(['authorId' => 42], $gridView->getVariables());
    }

    public function testGridViewHasNoVariablesByDefault(): void
    {
        /** @var BookGridComponent $bookGrid */
        $bookGrid = $this->createLiveComponent(name: BookGridComponent::class)->component();
        $gridView = $bookGrid->getGridView();

        $this->assertInstanceOf(VariablesAwareGridViewInterface::class, $gridView);
        $this->assertSame([], $gridView->getVariables());
    }

    public function testExpressionsOfTheDriverConfigurationAreEvaluatedWithoutGridVariables(): void
    {
        $component = $this->createLiveComponent(name: AmericanBookGridComponent::class);

        $html = $component->render()->toString();

        $this->assertStringContainsString('JURASSIC PARK', $html);
        $this->assertStringNotContainsString(self::FIRST_PAGE_BOOK_TITLE, $html);
    }

    public function testGridVariablesDefaultToTheRouteParameters(): void
    {
        $bookGrid = $this->mountBookGridOnRoute(['authorId' => '7', '_locale' => 'en']);

        $this->assertSame(['authorId' => '7'], $bookGrid->gridVariables);
        $this->assertSame(['authorId' => '7'], $bookGrid->getGridView()->getVariables());
    }

    public function testGridVariablesPassedWhenMountingAreNotReplacedByTheRouteParameters(): void
    {
        $bookGrid = $this->mountBookGridOnRoute(['authorId' => '7'], ['gridVariables' => ['authorId' => 42]]);

        $this->assertSame(['authorId' => 42], $bookGrid->gridVariables);
    }

    public function testRouteParametersAreNotInheritedWhenEmptyGridVariablesArePassedWhenMounting(): void
    {
        $bookGrid = $this->mountBookGridOnRoute(['authorId' => '7'], ['gridVariables' => []]);

        $this->assertSame([], $bookGrid->gridVariables);
        $this->assertSame([], $bookGrid->getGridView()->getVariables());
    }

    public function testGridViewIsBuiltOnlyOnceForTheSameParameters(): void
    {
        /** @var BookGridComponent $bookGrid */
        $bookGrid = $this->createLiveComponent(name: BookGridComponent::class)->component();
        $gridView = $bookGrid->getGridView();

        $this->assertSame($gridView, $bookGrid->getGridView());

        $bookGrid->nextPage();

        $this->assertNotSame($gridView, $bookGrid->getGridView());
    }

    public function testHasActiveCriteria(): void
    {
        /** @var BookGridComponent $bookGrid */
        $bookGrid = $this->createLiveComponent(name: BookGridComponent::class)->component();

        $this->assertFalse($bookGrid->hasActiveCriteria());

        $bookGrid->criteria = ['title' => ['value' => ''], 'author' => null];

        $this->assertFalse($bookGrid->hasActiveCriteria());

        $bookGrid->criteria = ['title' => ['value' => 'Jurassic'], 'author' => null];

        $this->assertTrue($bookGrid->hasActiveCriteria());
    }

    /**
     * @param array<string, mixed> $routeParameters
     * @param array<string, mixed> $data
     */
    private function mountBookGridOnRoute(array $routeParameters, array $data = []): BookGridComponent
    {
        return $this->mountBookGridOnRequest(new Request(attributes: ['_route_params' => $routeParameters]), $data);
    }

    /**
     * The filter components resolve their definition from a grid with single value author and state filters.
     *
     * @return array{gridName: string, filterName: string}
     */
    private function getFilterComponentData(string $filterName): array
    {
        return [
            'gridName' => 'app_book_with_filter_components',
            'filterName' => $filterName,
        ];
    }

    private function getJohnWatsonId(): string
    {
        /** @var Author $johnWatson */
        $johnWatson = AuthorFactory::repository()->findOneBy(['name' => 'John Watson']);

        return (string) $johnWatson->getId();
    }

    private function getMichaelCrichtonId(): string
    {
        /** @var Author $michaelCrichton */
        $michaelCrichton = AuthorFactory::repository()->findOneBy(['name' => 'Michael Crichton']);

        return (string) $michaelCrichton->getId();
    }
}
