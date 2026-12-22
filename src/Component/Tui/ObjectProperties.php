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

namespace Sylius\Component\Grid\Tui;

use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * The readable properties of an object (or the keys of an array) as one line of text each,
 * to show a row of a grid in full, beyond its fields.
 *
 * @experimental
 */
final class ObjectProperties implements ObjectPropertiesInterface
{
    private const MAX_LENGTH = 500;

    private readonly PropertyAccessorInterface $propertyAccessor;

    public function __construct(?PropertyAccessorInterface $propertyAccessor = null)
    {
        $this->propertyAccessor = $propertyAccessor ?? PropertyAccess::createPropertyAccessor();
    }

    public function toText(mixed $data): array
    {
        if (is_array($data)) {
            $values = [];

            foreach ($data as $key => $value) {
                $values[HtmlText::toLine((string) $key)] = $this->valueToText($value);
            }

            return $values;
        }

        if (!is_object($data)) {
            return ['value' => $this->valueToText($data)];
        }

        $values = [];

        foreach ($this->propertyNames($data) as $name) {
            try {
                if ($this->propertyAccessor->isReadable($data, $name)) {
                    $values[$name] = $this->valueToText($this->propertyAccessor->getValue($data, $name));
                }
            } catch (\Throwable $exception) {
                $values[$name] = '⚠ ' . HtmlText::toLine($exception->getMessage());
            }
        }

        return $values;
    }

    /**
     * The names of the properties of the class and of its parents, in their order of declaration.
     *
     * @return list<string>
     */
    private function propertyNames(object $object): array
    {
        $names = [];
        $class = new \ReflectionClass($object);

        // The parents too: their private properties are not listed by the class, and a Doctrine proxy extends the entity
        while (false !== $class) {
            foreach ($class->getProperties() as $property) {
                if (!$property->isStatic() && !str_starts_with($property->getName(), '__')) {
                    $names[] = $property->getName();
                }
            }

            $class = $class->getParentClass();
        }

        return array_values(array_unique($names));
    }

    private function valueToText(mixed $value): string
    {
        $text = match (true) {
            null === $value => '',
            is_bool($value) => $value ? 'true' : 'false',
            is_scalar($value) => (string) $value,
            $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i:s'),
            $value instanceof \BackedEnum => (string) $value->value,
            $value instanceof \UnitEnum => $value->name,
            $value instanceof \Stringable => (string) $value,
            is_array($value) => (string) json_encode($value, \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES | \JSON_PARTIAL_OUTPUT_ON_ERROR),
            $value instanceof \Countable => \sprintf('%d %s', count($value), 1 === count($value) ? 'item' : 'items'),
            is_object($value) => $this->objectToText($value),
            default => get_debug_type($value),
        };

        $text = HtmlText::toLine($text);

        return mb_strlen($text) > self::MAX_LENGTH ? mb_substr($text, 0, self::MAX_LENGTH) . '…' : $text;
    }

    /**
     * A related object as its short class name, with its id or its name when it has one.
     */
    private function objectToText(object $object): string
    {
        $class = (new \ReflectionClass($object))->getShortName();

        foreach (['id', 'code', 'name'] as $property) {
            try {
                if ($this->propertyAccessor->isReadable($object, $property)) {
                    $value = $this->propertyAccessor->getValue($object, $property);

                    if (is_scalar($value) || $value instanceof \Stringable) {
                        return \sprintf('%s %s', $class, 'id' === $property ? '#' . $value : (string) $value);
                    }
                }
            } catch (\Throwable) {
                // The next property may do
            }
        }

        return $class;
    }
}
