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

use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;

/**
 * Any Symfony form as inputs for a terminal, and the data their values make to submit it again.
 *
 * @experimental
 */
interface FormInputsInterface
{
    /**
     * The inputs of a form not submitted yet: each collection open to new entries gets an empty one to fill,
     * as the button of a browser adds one.
     *
     * @param FormInterface<mixed> $form
     * @param array<string, string> $groupLabels the label of some groups, their own label otherwise
     *
     * @return list<FormInput>
     */
    public function fromForm(FormInterface $form, array $groupLabels = []): array;

    /**
     * The inputs of the fields of the form, in groups: each child of the form is one.
     *
     * @param array<string, string> $groupLabels the label of some groups, their own label otherwise
     *
     * @return list<FormInput>
     */
    public function fromView(FormView $form, array $groupLabels = []): array;

    /**
     * The errors of the form itself, not of one of its fields.
     *
     * @return list<string>
     */
    public function getFormErrors(FormView $form): array;

    /**
     * The data the values of the inputs make, nested along their paths, to submit the form with.
     *
     * @param list<FormInput> $inputs
     * @param array<string, string|list<string>> $values the value of each input by key, the value of the input itself when missing
     * @param bool $withEmptyValues whether the empty values are kept (to clear a field) or left out (to filter nothing)
     *
     * @return array<string, mixed>
     */
    public function toData(array $inputs, array $values, bool $withEmptyValues = true): array;

    /**
     * The name of a field without label as a label: "firstName" reads "First name".
     */
    public function humanize(string $name): string;

    /**
     * The label translated; a translation key left untranslated ("sylius.ui.starts_with") reads as its last part ("Starts with").
     */
    public function translate(string $label, ?string $domain = null): string;
}
