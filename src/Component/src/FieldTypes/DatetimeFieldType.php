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
use Webmozart\Assert\Assert;

final class DatetimeFieldType implements FieldTypeInterface
{
    private DataExtractorInterface $dataExtractor;

    public function __construct(
        DataExtractorInterface $dataExtractor,
        private ?string $timezone = null,
    ) {
        $this->dataExtractor = $dataExtractor;
    }

    /**
     * @throws \InvalidArgumentException
     */
    public function render(Field $field, mixed $data, array $options): string
    {
        $value = $this->dataExtractor->get($field, $data);
        if (null === $value) {
            return '';
        }

        /** @var \DateTimeImmutable|\DateTime $value */
        Assert::isInstanceOf($value, \DateTimeInterface::class);

        if (null !== $options['timezone']) {
            /** @var string $timezone */
            $timezone = $options['timezone'];
            $value = $value->setTimezone(new \DateTimeZone($timezone));
        }

        /** @var string $format */
        $format = $options['format'];

        return $value->format($format);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('format', 'Y-m-d H:i:s');
        $resolver->setAllowedTypes('format', 'string');
        $resolver->setDefault('timezone', $this->timezone);
        $resolver->setAllowedTypes('timezone', ['null', 'string']);
        $resolver->setDefined('vars');
        $resolver->setAllowedTypes('vars', 'array');
    }
}

if (!class_exists(\Sylius\Component\Grid\FieldTypes\DatetimeFieldType::class, false)) {
    class_alias(DatetimeFieldType::class, \Sylius\Component\Grid\FieldTypes\DatetimeFieldType::class);
}
