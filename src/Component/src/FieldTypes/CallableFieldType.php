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

use Psr\Container\ContainerInterface;
use Sylius\Grid\DataExtractor\DataExtractorInterface;
use Sylius\Grid\Definition\Field;
use Sylius\Grid\Exception\UnexpectedValueException;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CallableFieldType implements FieldTypeInterface
{
    public function __construct(
        private DataExtractorInterface $dataExtractor,
        private ContainerInterface $locator,
    ) {
    }

    public function render(Field $field, mixed $data, array $options): string
    {
        if (isset($options['callable']) === isset($options['service'])) {
            throw new \RuntimeException('Exactly one of the "callable" or "service" options must be defined.');
        }

        $value = $this->dataExtractor->get($field, $data);
        $value = call_user_func($this->getCallable($options), $value);

        if (!is_scalar($value) && null !== $value && !(is_object($value) && method_exists($value, '__toString'))) {
            throw new UnexpectedValueException(\sprintf(
                'Callable field (name "%s") returned value could not be converted to string.',
                $field->getName(),
            ));
        }

        $value = (string) $value;

        if ($options['htmlspecialchars']) {
            $value = htmlspecialchars($value);
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $options
     */
    private function getCallable(array $options): callable
    {
        if (isset($options['callable'])) {
            return $options['callable'];
        }

        /** @var string $serviceId */
        $serviceId = $options['service'];

        if (!$this->locator->has($serviceId)) {
            throw new \RuntimeException(sprintf('Service "%s" not found, make sure it is tagged with "sylius.grid_field_callable_service".', $serviceId));
        }

        $service = $this->locator->get($serviceId);
        if (isset($options['method'])) {
            /** @var string $method */
            $method = $options['method'];
            $callable = [$service, $method];

            if (!is_callable($callable)) {
                throw new \RuntimeException(sprintf('The method "%s" is not callable on service "%s".', $method, $serviceId));
            }

            return $callable;
        }

        if (!is_callable($service)) {
            throw new \RuntimeException(sprintf('The service "%s" is not callable.', $serviceId));
        }

        return $service;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefined('callable');
        $resolver->setAllowedTypes('callable', 'callable');

        $resolver->setDefined('service');
        $resolver->setAllowedTypes('service', 'string');

        $resolver->setDefined('method');
        $resolver->setAllowedTypes('method', 'string');

        $resolver->setDefault('htmlspecialchars', true);
        $resolver->setAllowedTypes('htmlspecialchars', 'bool');
    }
}

if (!class_exists(\Sylius\Component\Grid\FieldTypes\CallableFieldType::class, false)) {
    class_alias(CallableFieldType::class, \Sylius\Component\Grid\FieldTypes\CallableFieldType::class);
}
