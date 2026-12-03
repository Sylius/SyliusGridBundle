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

namespace Sylius\Bundle\GridBundle\DefaultGrid;

use Sylius\Bundle\GridBundle\Builder\Action\CreateAction;
use Sylius\Bundle\GridBundle\Builder\Action\DeleteAction;
use Sylius\Bundle\GridBundle\Builder\Action\ShowAction;
use Sylius\Bundle\GridBundle\Builder\Action\UpdateAction;
use Sylius\Bundle\GridBundle\Builder\Field\DateTimeField;
use Sylius\Bundle\GridBundle\Builder\Field\EnumField;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Bundle\GridBundle\Builder\Field\TwigField;
use Sylius\Bundle\GridBundle\Builder\Filter\StringFilter;
use Sylius\Bundle\GridBundle\FieldGuesser\FieldGuesserInterface;
use Sylius\Bundle\GridBundle\FieldGuesser\GuessedField;
use Sylius\Bundle\GridBundle\FieldGuesser\GuessedFieldType;
use Sylius\Component\Grid\Builder\Field\FieldInterface;
use Sylius\Component\Grid\Builder\GridBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyInfo\Extractor\ReflectionExtractor;
use Symfony\Component\PropertyInfo\PropertyAccessExtractorInterface;

/**
 * @experimental
 */
final class DefaultGridBuilder implements DefaultGridBuilderInterface
{
    public const ACTION_CREATE = 'create';

    public const ACTION_SHOW = 'show';

    public const ACTION_UPDATE = 'update';

    public const ACTION_DELETE = 'delete';

    public const ACTION_BULK_DELETE = 'bulk_delete';

    public const ACTIONS = [
        self::ACTION_CREATE,
        self::ACTION_SHOW,
        self::ACTION_UPDATE,
        self::ACTION_DELETE,
        self::ACTION_BULK_DELETE,
    ];

    public const SEARCH_FILTER_NAME = 'search';

    private OptionsResolver $optionsResolver;

    public function __construct(
        private readonly FieldGuesserInterface $fieldGuesser,
        private readonly PropertyAccessExtractorInterface $propertyAccessExtractor = new ReflectionExtractor(),
    ) {
        $this->optionsResolver = new OptionsResolver();
        $this->optionsResolver
            ->setDefault('actions', [self::ACTION_CREATE, self::ACTION_UPDATE, self::ACTION_DELETE, self::ACTION_BULK_DELETE])
            ->setAllowedTypes('actions', 'string[]')
            ->setAllowedValues('actions', static function (array $actions): bool {
                foreach ($actions as $action) {
                    if (!\in_array($action, self::ACTIONS, true)) {
                        return false;
                    }
                }

                return true;
            })
            ->setDefault('limits', [10, 25, 50])
            ->setAllowedTypes('limits', 'int[]')
            ->setDefault('boolean_template', null)
            ->setAllowedTypes('boolean_template', ['null', 'string'])
            ->setDefault('search_filter', true)
            ->setAllowedTypes('search_filter', 'bool')
        ;
    }

    public function build(GridBuilderInterface $gridBuilder, string $resourceClass, array $options = []): void
    {
        /** @var array{actions: list<string>, limits: list<int>, boolean_template: string|null, search_filter: bool} $options */
        $options = $this->optionsResolver->resolve($options);

        $searchableFields = [];

        foreach ($this->fieldGuesser->guess($resourceClass) as $guessedField) {
            // The grid reads the values with the property accessor: skip the fields without getter
            if (true !== $this->propertyAccessExtractor->isReadable($resourceClass, $guessedField->name)) {
                continue;
            }

            $gridBuilder->addField(
                $this->createField($guessedField, $options['boolean_template'])
                    ->setLabel(self::humanize($guessedField->name))
                    ->setSortable(true),
            );

            if (\in_array($guessedField->type, [GuessedFieldType::String, GuessedFieldType::Text], true)) {
                $searchableFields[] = $guessedField->name;
            }
        }

        if ($options['search_filter'] && [] !== $searchableFields) {
            $gridBuilder->addFilter(
                StringFilter::create(self::SEARCH_FILTER_NAME, $searchableFields, StringFilter::TYPE_CONTAINS)
                    ->setLabel('sylius.ui.search'),
            );
        }

        $this->addActions($gridBuilder, $options['actions']);

        $gridBuilder->setLimits($options['limits']);
    }

    /**
     * Same as the Symfony Form labels: "publishedAt" becomes "Published at".
     */
    private static function humanize(string $text): string
    {
        return ucfirst(strtolower(trim((string) preg_replace(['/([A-Z])/', '/[_\s]+/'], ['_$1', ' '], $text))));
    }

    private function createField(GuessedField $guessedField, ?string $booleanTemplate): FieldInterface
    {
        return match ($guessedField->type) {
            GuessedFieldType::DateTime => DateTimeField::create($guessedField->name),
            GuessedFieldType::Date => DateTimeField::create($guessedField->name, 'Y-m-d'),
            GuessedFieldType::Time => DateTimeField::create($guessedField->name, 'H:i:s'),
            GuessedFieldType::Enum => EnumField::create($guessedField->name),
            GuessedFieldType::Boolean => null !== $booleanTemplate
                ? TwigField::create($guessedField->name, $booleanTemplate)
                : StringField::create($guessedField->name),
            default => StringField::create($guessedField->name),
        };
    }

    /**
     * @param list<string> $actions
     */
    private function addActions(GridBuilderInterface $gridBuilder, array $actions): void
    {
        if (\in_array(self::ACTION_CREATE, $actions, true)) {
            $gridBuilder->withMainActions(CreateAction::create());
        }

        $itemActions = [];

        if (\in_array(self::ACTION_SHOW, $actions, true)) {
            $itemActions[] = ShowAction::create();
        }

        if (\in_array(self::ACTION_UPDATE, $actions, true)) {
            $itemActions[] = UpdateAction::create();
        }

        if (\in_array(self::ACTION_DELETE, $actions, true)) {
            $itemActions[] = DeleteAction::create();
        }

        if ([] !== $itemActions) {
            $gridBuilder->withItemActions(...$itemActions);
        }

        if (\in_array(self::ACTION_BULK_DELETE, $actions, true)) {
            $gridBuilder->withBulkActions(DeleteAction::create());
        }
    }
}
