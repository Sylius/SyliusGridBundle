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

namespace Sylius\Bundle\GridBundle\Tui;

use Sylius\Bundle\GridBundle\Parser\OptionsParserInterface;
use Sylius\Component\Grid\Definition\Field;
use Sylius\Component\Grid\FieldTypes\FieldTypeInterface;
use Sylius\Component\Grid\Tui\FieldRendererInterface;
use Sylius\Component\Registry\ServiceRegistryInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * Renders a field with its field type, as the HTML grid does.
 *
 * @experimental
 */
final class FieldRenderer implements FieldRendererInterface
{
    public function __construct(
        private readonly ServiceRegistryInterface $fieldsRegistry,
        private readonly OptionsParserInterface $optionsParser,
    ) {
    }

    public function render(Field $field, mixed $data): string
    {
        /** @var FieldTypeInterface $fieldType */
        $fieldType = $this->fieldsRegistry->get($field->getType());
        $resolver = new OptionsResolver();
        $fieldType->configureOptions($resolver);

        $options = $field->getOptions();

        $options = $this->optionsParser->parseOptions($options);

        /** @var array<string, mixed> $options */
        $options = $resolver->resolve($options);

        return (string) $fieldType->render($field, $data, $options);
    }
}
