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

namespace Sylius\Grid\DefaultGrid;

use Sylius\Grid\Builder\Action\CreateAction;
use Sylius\Grid\Builder\Action\DeleteAction;
use Sylius\Grid\Builder\Action\ShowAction;
use Sylius\Grid\Builder\Action\UpdateAction;
use Sylius\Grid\Builder\Field\DateTimeField;
use Sylius\Grid\Builder\Field\EnumField;
use Sylius\Grid\Builder\Field\FieldInterface;
use Sylius\Grid\Builder\Field\StringField;
use Sylius\Grid\Builder\Field\TwigField;
use Sylius\Grid\Builder\Filter\StringFilter;
use Sylius\Grid\Builder\GridBuilderInterface;
use Sylius\Grid\FieldGuesser\FieldGuesserInterface;
use Sylius\Grid\FieldGuesser\GuessedField;
use Sylius\Grid\FieldGuesser\GuessedFieldType;
use Sylius\Grid\FieldGuesser\LabelPropertyGuesser;
use Sylius\Grid\FieldGuesser\LabelPropertyGuesserInterface;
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
        private readonly LabelPropertyGuesserInterface $labelPropertyGuesser = new LabelPropertyGuesser(),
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

            $field = $this->createField($guessedField, $options['boolean_template']);

            if (null === $field) {
                continue;
            }

            $gridBuilder->addField($field->setLabel(self::humanize($guessedField->name)));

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

    private function createField(GuessedField $guessedField, ?string $booleanTemplate): ?FieldInterface
    {
        $name = $guessedField->name;

        return match ($guessedField->type) {
            GuessedFieldType::DateTime => DateTimeField::create($name)->setSortable(true),
            GuessedFieldType::Date => DateTimeField::create($name, 'Y-m-d')->setSortable(true),
            GuessedFieldType::Time => DateTimeField::create($name, 'H:i:s')->setSortable(true),
            GuessedFieldType::Enum => EnumField::create($name)->setSortable(true),
            GuessedFieldType::Boolean => (null !== $booleanTemplate ? TwigField::create($name, $booleanTemplate) : StringField::create($name))->setSortable(true),
            GuessedFieldType::Relation => $this->createRelationField($guessedField),
            // Collections and embedded objects cannot be displayed as a single value
            GuessedFieldType::RelationCollection,
            GuessedFieldType::Embedded => null,
            default => StringField::create($name)->setSortable(true),
        };
    }

    /**
     * Displays the label property of the related object, or the object itself when it can be cast to string.
     * Only non-nullable relations are sortable through their label property: sorting joins the relation
     * with an inner join, which would drop the rows without related object.
     */
    private function createRelationField(GuessedField $guessedField): ?FieldInterface
    {
        if (null === $guessedField->targetClass) {
            return null;
        }

        $labelProperty = $this->labelPropertyGuesser->guess($guessedField->targetClass);

        if (null !== $labelProperty) {
            $path = $guessedField->name . '.' . $labelProperty;

            $field = StringField::create($guessedField->name)->setPath($path);

            return $guessedField->nullable ? $field : $field->setSortable(true, $path);
        }

        if (method_exists($guessedField->targetClass, '__toString')) {
            return StringField::create($guessedField->name);
        }

        return null;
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

if (!class_exists(\Sylius\Component\Grid\DefaultGrid\DefaultGridBuilder::class, false)) {
    class_alias(DefaultGridBuilder::class, \Sylius\Component\Grid\DefaultGrid\DefaultGridBuilder::class);
}
