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

namespace Sylius\Grid\Renderer;

use Sylius\Component\Registry\ServiceRegistryInterface;
use Sylius\Grid\Definition\Action;
use Sylius\Grid\Definition\Field;
use Sylius\Grid\Definition\Filter;
use Sylius\Grid\FieldTypes\FieldTypeInterface;
use Sylius\Grid\Parser\ActionOptionsParserInterface;
use Sylius\Grid\Parser\OptionsParserInterface;
use Sylius\Grid\Symfony\Form\Registry\FormTypeRegistryInterface;
use Sylius\Grid\Theme\GridThemeEngine;
use Sylius\Grid\View\GridViewInterface;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Twig\Environment;

final class TwigGridRenderer implements GridRendererInterface
{
    public function __construct(
        private readonly Environment $twig,
        private readonly ServiceRegistryInterface $fieldsRegistry,
        private readonly FormFactoryInterface $formFactory,
        private readonly FormTypeRegistryInterface $formTypeRegistry,
        private readonly string $defaultTemplate,
        /** @var array<string, string> $actionTemplates */
        private readonly array $actionTemplates = [],
        /** @var array<string, string> $filterTemplates */
        private readonly array $filterTemplates = [],
        private readonly ?OptionsParserInterface $optionsParser = null,
        private readonly ?ActionOptionsParserInterface $actionOptionsParser = null,
        private readonly ?GridThemeEngine $themeEngine = null,
    ) {
        if (null === $optionsParser) {
            trigger_deprecation(
                'sylius/grid-bundle',
                '1.14',
                'Not passing an instance of "%s" as the eighth constructor argument of "%s" is deprecated.',
                OptionsParserInterface::class,
                self::class,
            );
        }
    }

    public function render(GridViewInterface $gridView, ?string $template = null)
    {
        return $this->twig->render($template ?: $this->defaultTemplate, ['grid' => $gridView]);
    }

    public function renderField(GridViewInterface $gridView, Field $field, $data)
    {
        /** @var FieldTypeInterface $fieldType */
        $fieldType = $this->fieldsRegistry->get($field->getType());
        $resolver = new OptionsResolver();
        $fieldType->configureOptions($resolver);

        $options = $field->getOptions();
        if (null !== $this->optionsParser) {
            $options = $this->optionsParser->parseOptions($options);
        }

        /** @var array<string, mixed> $options */
        $options = $resolver->resolve($options);

        return $fieldType->render($field, $data, $options);
    }

    public function renderAction(GridViewInterface $gridView, Action $action, $data = null)
    {
        $type = $action->getType();
        $template = $action->getTemplate() ?? $this->actionTemplates[$type] ?? $this->themeEngine?->findTypeTemplate($gridView, 'action', $type);

        if (null === $template) {
            throw new \InvalidArgumentException(sprintf('Missing template for action type "%s".', $type));
        }

        $context = [
            'grid' => $gridView,
            'action' => $action,
            'data' => $data,
        ];

        if (null !== $this->actionOptionsParser) {
            $context['options'] = $this->actionOptionsParser->parseActionOptions($action->getOptions(), $gridView, $data);
        }

        return $this->twig->render($template, $context);
    }

    public function renderFilter(GridViewInterface $gridView, Filter $filter)
    {
        $template = $this->getFilterTemplate($gridView, $filter);

        $form = $this->formFactory->createNamed('criteria', FormType::class, [], [
            'allow_extra_fields' => true,
            'csrf_protection' => false,
            'required' => false,
        ]);
        $form->add(
            $filter->getName(),
            $this->formTypeRegistry->get($filter->getType(), 'default'),
            $filter->getFormOptions(),
        );

        /** @var array<string, mixed> $criteria */
        $criteria = $gridView->getParameters()->get('criteria', []);
        $form->submit($criteria);

        $formView = $form->get($filter->getName())->createView();
        $idPrefix = $this->themeEngine?->getFilterIdPrefix($gridView);
        if (null !== $idPrefix) {
            $this->prefixIds($formView, $idPrefix);
        }

        return $this->twig->render($template, [
            'grid' => $gridView,
            'filter' => $filter,
            'form' => $formView,
        ]);
    }

    /**
     * Prefixes the ids of the fields, which their labels target, but not their names, which the request uses.
     */
    private function prefixIds(FormView $formView, string $prefix): void
    {
        /** @var array{id: string, prototype?: FormView|null, ...} $vars */
        $vars = $formView->vars;
        $formView->vars = [...$vars, 'id' => $prefix . $vars['id']];

        // The template of the entries added to a collection is not one of its children
        if (isset($vars['prototype'])) {
            $this->prefixIds($vars['prototype'], $prefix);
        }

        foreach ($formView->children as $child) {
            $this->prefixIds($child, $prefix);
        }
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function getFilterTemplate(GridViewInterface $gridView, Filter $filter): string
    {
        $template = $filter->getTemplate();
        if (null !== $template) {
            return $template;
        }

        $type = $filter->getType();
        $template = $this->filterTemplates[$type] ?? $this->themeEngine?->findTypeTemplate($gridView, 'filter', $type);
        if (null === $template) {
            throw new \InvalidArgumentException(sprintf('Missing template for filter type "%s".', $type));
        }

        return $template;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\Renderer\TwigGridRenderer::class, false)) {
    class_alias(TwigGridRenderer::class, \Sylius\Bundle\GridBundle\Renderer\TwigGridRenderer::class);
}
