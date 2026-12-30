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
use Twig\Environment;

final class TwigFieldType implements FieldTypeInterface
{
    private DataExtractorInterface $dataExtractor;

    private Environment $twig;

    public function __construct(DataExtractorInterface $dataExtractor, Environment $twig)
    {
        $this->dataExtractor = $dataExtractor;
        $this->twig = $twig;
    }

    public function render(Field $field, mixed $data, array $options): string
    {
        if ('.' !== $field->getPath()) {
            $data = $this->dataExtractor->get($field, $data);
        }

        /** @var string $template */
        $template = $options['template'];

        return $this->twig->render($template, ['data' => $data, 'options' => $options]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('template');
        $resolver->setAllowedTypes('template', 'string');

        $resolver->setDefined('vars');
        $resolver->setAllowedTypes('vars', 'array');
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\FieldTypes\TwigFieldType::class, false)) {
    class_alias(TwigFieldType::class, \Sylius\Bundle\GridBundle\FieldTypes\TwigFieldType::class);
}
