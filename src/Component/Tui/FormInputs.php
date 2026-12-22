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

use Symfony\Component\Form\ChoiceList\View\ChoiceGroupView;
use Symfony\Component\Form\ChoiceList\View\ChoiceView;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Any Symfony form as inputs for a terminal, and the data their values make to submit it again:
 * the filters of a grid, the form of a resource.
 *
 * A choice is a choice of its own (expanded or not), a checkbox a checkbox, a file the path of a local one,
 * a compound field is walked through, and anything else is a text.
 *
 * @experimental
 */
final class FormInputs implements FormInputsInterface
{
    public function __construct(
        private readonly ?TranslatorInterface $translator = null,
        private readonly ?ChoiceSearchInterface $choiceSearch = null,
    ) {
    }

    public function fromForm(FormInterface $form, array $groupLabels = []): array
    {
        if (!$form->isSubmitted()) {
            $this->addEmptyEntries($form);
        }

        return $this->fromView($form->createView(), $groupLabels);
    }

    public function fromView(FormView $form, array $groupLabels = []): array
    {
        $inputs = [];

        foreach ($form->children as $name => $child) {
            $name = (string) $name;
            $groupLabel = $groupLabels[$name] ?? $this->label($child);
            array_push($inputs, ...$this->collect($child, $name, $groupLabel, [$name], null, null));
        }

        return $inputs;
    }

    public function getFormErrors(FormView $form): array
    {
        return $this->errors($form);
    }

    public function toData(array $inputs, array $values, bool $withEmptyValues = true): array
    {
        $data = [];
        $filledEntries = [];

        foreach ($inputs as $input) {
            $value = $values[$input->getKey()] ?? $input->value;

            if (null !== $input->entry && '' !== $value && [] !== $value) {
                $filledEntries[$input->entry] = true;
            }
        }

        foreach ($inputs as $input) {
            $value = $values[$input->getKey()] ?? $input->value;

            // An entry of a collection left empty is not submitted: a new one is not added, an emptied one is removed
            if (null !== $input->entry && !isset($filledEntries[$input->entry])) {
                continue;
            }

            // An unchecked checkbox is not submitted, as in a browser
            if (FormInput::CHECKBOX === $input->kind && '' === $value) {
                continue;
            }

            if (FormInput::FILE === $input->kind) {
                $value = is_string($value) ? $this->upload($value) : null;
            }

            if (!$withEmptyValues && ('' === $value || [] === $value)) {
                continue;
            }

            $data = $this->setAt($data, $input->path, $value);
        }

        /** @var array<string, mixed> $data */
        return $data;
    }

    /**
     * An empty entry in each collection of the form open to new ones, at the end.
     *
     * @param FormInterface<mixed> $form
     */
    private function addEmptyEntries(FormInterface $form): void
    {
        foreach ($form as $child) {
            $config = $child->getConfig();

            if ($config->hasOption('entry_type') && true === $config->getOption('allow_add')) {
                $keys = array_map('intval', array_filter(array_keys($child->all()), 'is_numeric'));
                /** @var class-string<FormTypeInterface<mixed>> $entryType */
                $entryType = $config->getOption('entry_type');
                /** @var array<string, mixed> $entryOptions */
                $entryOptions = $config->getOption('entry_options', []);
                $child->add((string) ([] === $keys ? 0 : max($keys) + 1), $entryType, ['required' => false] + $entryOptions);

                continue;
            }

            $this->addEmptyEntries($child);
        }
    }

    /**
     * A local file as an uploaded one, from a copy: the form may move it, as it moves an upload.
     * Nothing for an empty path, as a browser sends no file; the path itself when it is not a file, for the form to refuse it.
     */
    private function upload(string $path): UploadedFile|string|null
    {
        $path = trim($path);

        if ('' === $path) {
            return null;
        }

        $path = str_starts_with($path, '~/') ? getenv('HOME') . substr($path, 1) : $path;

        if (!is_file($path) || !is_readable($path)) {
            return $path;
        }

        $copy = tempnam(sys_get_temp_dir(), 'sylius_tui_');

        if (false === $copy || !copy($path, $copy)) {
            return $path;
        }

        return new UploadedFile($copy, basename($path), null, null, true);
    }

    /**
     * @param list<string> $path
     * @param string|null $parentLabel the label of the field holding this one, null for the field of the group itself
     * @param string|null $entry the key of the entry of a collection holding this field
     *
     * @return list<FormInput>
     */
    private function collect(FormView $view, string $group, string $groupLabel, array $path, ?string $parentLabel, ?string $entry): array
    {
        /** @var list<string> $blockPrefixes */
        $blockPrefixes = $this->vars($view)['block_prefixes'] ?? [];
        // A nested field reads with the label of its parent: "From › Date"; an entry of a collection with its number: "#2"
        $label = match (true) {
            null === $parentLabel => '',
            null !== $entry && $entry === implode('.', $path) => $parentLabel,
            default => implode(' › ', array_filter([$parentLabel, $this->label($view)], static fn (string $part): bool => '' !== $part)),
        };
        $errors = $this->errors($view);

        if (in_array('hidden', $blockPrefixes, true)) {
            return [];
        }

        if (in_array('choice', $blockPrefixes, true)) {
            $multiple = (bool) ($this->vars($view)['multiple'] ?? false);
            /** @var string|list<string>|null $value */
            $value = $this->vars($view)['value'] ?? ($multiple ? [] : '');
            $preferredChoices = $this->vars($view)['preferred_choices'] ?? [];
            $otherChoices = $this->vars($view)['choices'] ?? [];
            /** @var array<ChoiceView|ChoiceGroupView> $choiceViews */
            $choiceViews = array_merge(is_array($preferredChoices) ? $preferredChoices : [], is_array($otherChoices) ? $otherChoices : []);
            $domain = $this->vars($view)['choice_translation_domain'] ?? null;

            return [new FormInput(
                $group,
                $groupLabel,
                $path,
                $label,
                FormInput::CHOICE,
                $multiple ? array_values(array_map('strval', (array) $value)) : (string) (is_array($value) ? '' : $value),
                $this->choices($choiceViews, is_string($domain) || false === $domain ? $domain : null),
                $multiple,
                $errors,
                $this->choiceSearch?->forView($view),
                $entry,
            )];
        }

        // A file is never filled: its path is typed to upload it, an empty one keeps the current file
        if (in_array('file', $blockPrefixes, true)) {
            return [new FormInput($group, $groupLabel, $path, '' === $label ? $groupLabel : $label, FormInput::FILE, '', errors: $errors, entry: $entry)];
        }

        if (in_array('checkbox', $blockPrefixes, true)) {
            $checkedValue = $this->vars($view)['value'] ?? '1';
            $checkedValue = is_scalar($checkedValue) ? (string) $checkedValue : '1';

            return [new FormInput($group, $groupLabel, $path, $label, FormInput::CHECKBOX, ($this->vars($view)['checked'] ?? false) ? $checkedValue : '', [['label' => '' === $label ? $groupLabel : $label, 'value' => $checkedValue]], errors: $errors, entry: $entry)];
        }

        if ([] !== $view->children && ($this->vars($view)['compound'] ?? false)) {
            $inputs = [];
            // The children of a collection are its entries, numbered
            $isCollection = in_array('collection', $blockPrefixes, true);

            foreach ($view->children as $name => $child) {
                $childPath = [...$path, (string) $name];
                $childLabel = $isCollection ? implode(' ', array_filter([$label, '#' . ((int) $name + 1)])) : $label;
                array_push($inputs, ...$this->collect($child, $group, $groupLabel, $childPath, $childLabel, $isCollection ? implode('.', $childPath) : $entry));
            }

            return $inputs;
        }

        $value = $this->vars($view)['value'] ?? '';

        return [new FormInput($group, $groupLabel, $path, $label, FormInput::TEXT, is_scalar($value) ? (string) $value : '', errors: $errors, entry: $entry)];
    }

    /**
     * @return list<string>
     */
    private function errors(FormView $view): array
    {
        $errors = [];
        $formErrors = $this->vars($view)['errors'] ?? [];

        if (!is_iterable($formErrors)) {
            return [];
        }

        foreach ($formErrors as $error) {
            if ($error instanceof FormError) {
                $errors[] = $error->getMessage();
            }
        }

        return $errors;
    }

    /**
     * @param array<ChoiceView|ChoiceGroupView> $views
     *
     * @return list<array{label: string, value: string}>
     */
    private function choices(array $views, string|false|null $domain): array
    {
        $choices = [];

        foreach ($views as $view) {
            if ($view instanceof ChoiceGroupView) {
                /** @var array<ChoiceView|ChoiceGroupView> $groupChoices */
                $groupChoices = $view->choices;
                array_push($choices, ...$this->choices($groupChoices, $domain));

                continue;
            }

            /** @var string $value */
            $value = $view->value;
            /** @var string|TranslatableInterface|false|null $label */
            $label = $view->label;
            $label = match (true) {
                $label instanceof TranslatableInterface => null === $this->translator ? $value : $label->trans($this->translator),
                false === $label => $value,
                default => false === $domain ? (string) $label : $this->translate((string) $label, $domain),
            };

            $choices[$value] = ['label' => HtmlText::toLine($label), 'value' => $value];
        }

        return array_values($choices);
    }

    /**
     * The variables of the view, whose properties have no type before Symfony 7.
     *
     * @return array<string, mixed>
     */
    private function vars(FormView $view): array
    {
        /** @var array<string, mixed> $vars */
        $vars = $view->vars;

        return $vars;
    }

    private function label(FormView $view): string
    {
        $label = $this->vars($view)['label'] ?? null;

        if (false === $label) {
            return '';
        }

        if (!is_string($label) || '' === $label) {
            /** @var string $name */
            $name = $this->vars($view)['name'] ?? '';

            return $this->humanize($name);
        }

        $domain = $this->vars($view)['translation_domain'] ?? null;

        return false === $domain ? $label : $this->translate($label, is_string($domain) ? $domain : null);
    }

    public function humanize(string $name): string
    {
        return ucfirst(strtolower(trim((string) preg_replace(['/([A-Z])/', '/[_\s]+/'], ['_$1', ' '], $name))));
    }

    public function translate(string $label, ?string $domain = null): string
    {
        $translated = null === $this->translator ? $label : $this->translator->trans($label, [], $domain);

        if ($translated === $label && 1 === preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+)+$/', $label)) {
            return $this->humanize((string) preg_replace('/_label$/', '', (string) substr($label, (int) strrpos($label, '.') + 1)));
        }

        return $translated;
    }

    /**
     * The array with the value set at this path, the missing levels created.
     *
     * @param array<array-key, mixed> $array
     * @param list<string> $path
     *
     * @return array<array-key, mixed>
     */
    private function setAt(array $array, array $path, mixed $value): array
    {
        $segment = array_shift($path);

        if (null === $segment) {
            return $array;
        }

        if ([] === $path) {
            $array[$segment] = $value;

            return $array;
        }

        $array[$segment] = $this->setAt(is_array($array[$segment] ?? null) ? $array[$segment] : [], $path, $value);

        return $array;
    }
}
