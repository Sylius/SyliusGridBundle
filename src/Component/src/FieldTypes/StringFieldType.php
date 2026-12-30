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

namespace Sylius\Grid\FieldTypes;

use Sylius\Grid\DataExtractor\DataExtractorInterface;
use Sylius\Grid\Definition\Field;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class StringFieldType implements FieldTypeInterface
{
    private DataExtractorInterface $dataExtractor;

    public function __construct(DataExtractorInterface $dataExtractor)
    {
        $this->dataExtractor = $dataExtractor;
    }

    public function render(Field $field, mixed $data, array $options): string
    {
        /** @var string|null $value */
        $value = $this->dataExtractor->get($field, $data);

        return htmlspecialchars((string) $value);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefined('vars');
        $resolver->setAllowedTypes('vars', 'array');
    }
}

if (!class_exists(\Sylius\Component\Grid\FieldTypes\StringFieldType::class, false)) {
    class_alias(StringFieldType::class, \Sylius\Component\Grid\FieldTypes\StringFieldType::class);
}
