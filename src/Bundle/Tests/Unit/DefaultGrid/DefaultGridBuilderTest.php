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

namespace Sylius\Bundle\GridBundle\Tests\Unit\DefaultGrid;

use App\Enum\AdminUserStatusEnum;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Bundle\GridBundle\DefaultGrid\DefaultGridBuilder;
use Sylius\Bundle\GridBundle\FieldGuesser\GuessedField;
use Sylius\Bundle\GridBundle\FieldGuesser\GuessedFieldType;
use Sylius\Component\Grid\Builder\GridBuilder;
use Symfony\Component\OptionsResolver\Exception\InvalidOptionsException;

final class DefaultGridBuilderTest extends TestCase
{
    #[Test]
    public function it_adds_a_sortable_field_with_a_humanized_label_per_guessed_field(): void
    {
        $configuration = $this->build();

        $this->assertSame([
            'title' => ['string', 'Title', true, []],
            'description' => ['string', 'Description', true, []],
            'pageCount' => ['string', 'Page count', true, []],
            'price' => ['string', 'Price', true, []],
            'enabled' => ['string', 'Enabled', true, []],
            'publishedAt' => ['datetime', 'Published at', true, ['format' => 'Y-m-d H:i:s']],
            'releaseDate' => ['datetime', 'Release date', true, ['format' => 'Y-m-d']],
            'opening_time' => ['datetime', 'Opening time', true, ['format' => 'H:i:s']],
            'status' => ['enum', 'Status', true, []],
        ], array_map(
            static fn (array $field): array => [$field['type'], $field['label'], $field['sortable'], $field['options'] ?? []],
            $configuration['fields'],
        ));
    }

    #[Test]
    public function it_skips_the_fields_that_cannot_be_read(): void
    {
        $configuration = $this->build();

        $this->assertArrayNotHasKey('internalNote', $configuration['fields']);
        $this->assertNotContains('internalNote', $configuration['filters']['search']['options']['fields']);
    }

    #[Test]
    public function it_renders_booleans_with_the_configured_template(): void
    {
        $configuration = $this->build(['boolean_template' => 'field/boolean.html.twig']);

        $this->assertSame('twig', $configuration['fields']['enabled']['type']);
        $this->assertSame(['template' => 'field/boolean.html.twig'], $configuration['fields']['enabled']['options']);
    }

    #[Test]
    public function it_adds_a_search_filter_on_string_and_text_fields(): void
    {
        $configuration = $this->build();

        $this->assertSame(['search'], array_keys($configuration['filters']));
        $this->assertSame('string', $configuration['filters']['search']['type']);
        $this->assertSame('sylius.ui.search', $configuration['filters']['search']['label']);
        $this->assertSame(['fields' => ['title', 'description']], $configuration['filters']['search']['options']);
    }

    #[Test]
    public function it_does_not_add_the_search_filter_when_disabled(): void
    {
        $this->assertArrayNotHasKey('filters', $this->build(['search_filter' => false]));
    }

    #[Test]
    public function it_does_not_add_the_search_filter_without_string_fields(): void
    {
        $gridBuilder = GridBuilder::create('movie', Movie::class);

        (new DefaultGridBuilder(new InMemoryFieldGuesser([
            Movie::class => [new GuessedField('pageCount', GuessedFieldType::Integer)],
        ])))->build($gridBuilder, Movie::class);

        $this->assertArrayNotHasKey('filters', $gridBuilder->toArray());
    }

    #[Test]
    public function it_adds_create_update_delete_and_bulk_delete_actions_by_default(): void
    {
        $configuration = $this->build();

        $this->assertSame(['main', 'item', 'bulk'], array_keys($configuration['actions']));
        $this->assertSame(['create'], array_keys($configuration['actions']['main']));
        $this->assertSame(['update', 'delete'], array_keys($configuration['actions']['item']));
        $this->assertSame(['delete'], array_keys($configuration['actions']['bulk']));
    }

    #[Test]
    public function it_only_adds_the_given_actions(): void
    {
        $configuration = $this->build(['actions' => ['show']]);

        $this->assertSame(['item'], array_keys($configuration['actions']));
        $this->assertSame(['show'], array_keys($configuration['actions']['item']));
    }

    #[Test]
    public function it_adds_no_actions_when_none_are_given(): void
    {
        $this->assertArrayNotHasKey('actions', $this->build(['actions' => []]));
    }

    #[Test]
    public function it_throws_an_exception_for_an_unknown_action(): void
    {
        $this->expectException(InvalidOptionsException::class);

        $this->build(['actions' => ['archive']]);
    }

    #[Test]
    public function it_sets_the_limits(): void
    {
        $this->assertSame([10, 25, 50], $this->build()['limits']);
        $this->assertSame([5, 15], $this->build(['limits' => [5, 15]])['limits']);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private function build(array $options = []): array
    {
        $gridBuilder = GridBuilder::create('movie', Movie::class);

        $defaultGridBuilder = new DefaultGridBuilder(new InMemoryFieldGuesser([
            Movie::class => [
                new GuessedField('title', GuessedFieldType::String),
                new GuessedField('description', GuessedFieldType::Text),
                new GuessedField('pageCount', GuessedFieldType::Integer),
                new GuessedField('price', GuessedFieldType::Float),
                new GuessedField('enabled', GuessedFieldType::Boolean),
                new GuessedField('publishedAt', GuessedFieldType::DateTime),
                new GuessedField('releaseDate', GuessedFieldType::Date),
                new GuessedField('opening_time', GuessedFieldType::Time),
                new GuessedField('status', GuessedFieldType::Enum, AdminUserStatusEnum::class),
                new GuessedField('internalNote', GuessedFieldType::String),
            ],
        ]));

        /** @phpstan-ignore argument.type */
        $defaultGridBuilder->build($gridBuilder, Movie::class, $options);

        return $gridBuilder->toArray();
    }
}
