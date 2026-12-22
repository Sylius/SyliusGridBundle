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

use Symfony\Component\Form\FormView;
use Symfony\Contracts\Service\ResetInterface;
use Symfony\UX\Autocomplete\AutocompleteResultsExecutor;
use Symfony\UX\Autocomplete\AutocompleterRegistry;
use Symfony\UX\Autocomplete\OptionsAwareAutocompleterInterface;
use Symfony\UX\Autocomplete\OptionsAwareEntityAutocompleterInterface;

/**
 * The choices of a Symfony UX autocomplete field, searched as a browser asks its endpoint for them, but without
 * HTTP: its autocompleter, found by the alias in the URL of the field, runs the search.
 *
 * Optional: without symfony/ux-autocomplete, no field is searched.
 *
 * @experimental
 */
final class AutocompleteSearch implements ChoiceSearchInterface
{
    private const URL_ATTRIBUTE = 'data-symfony--ux-autocomplete--autocomplete-url-value';

    public function __construct(
        private readonly ?AutocompleterRegistry $registry = null,
        private readonly ?AutocompleteResultsExecutor $executor = null,
    ) {
    }

    public function forView(FormView $view): ?\Closure
    {
        if (null === $this->registry || null === $this->executor) {
            return null;
        }

        /** @var array<string, mixed> $attributes */
        $attributes = is_array($view->vars['attr'] ?? null) ? $view->vars['attr'] : [];
        $url = $attributes[self::URL_ATTRIBUTE] ?? null;

        if (!is_string($url)) {
            return null;
        }

        // The alias of the autocompleter ends the path of its URL: /admin/autocomplete/app_admin_speaker
        $alias = basename((string) parse_url($url, \PHP_URL_PATH));
        $autocompleter = $this->registry->getAutocompleter($alias);

        if (null === $autocompleter) {
            return null;
        }

        $executor = $this->executor;
        $extraOptions = $this->extraOptions($url);

        return static function (string $query) use ($executor, $autocompleter, $extraOptions): array {
            // As its endpoint does, but for each search: the autocompleter may be shared by several fields,
            // and it refuses new options until it is reset once it has been used
            if ($autocompleter instanceof OptionsAwareAutocompleterInterface || $autocompleter instanceof OptionsAwareEntityAutocompleterInterface) {
                if ($autocompleter instanceof ResetInterface) {
                    $autocompleter->reset();
                }

                $autocompleter->setOptions(['extra_options' => $extraOptions]);
            }

            $choices = [];

            foreach ($executor->fetchResults($autocompleter, $query, 1)->results as $result) {
                $value = $result['value'] ?? null;
                $text = $result['text'] ?? null;

                if (is_scalar($value) && is_scalar($text)) {
                    $choices[] = ['label' => HtmlText::toLine((string) $text), 'value' => (string) $value];
                }
            }

            return $choices;
        };
    }

    /**
     * The extra options of the field, which its URL carries as JSON in base 64.
     *
     * @return array<array-key, mixed>
     */
    private function extraOptions(string $url): array
    {
        parse_str((string) parse_url($url, \PHP_URL_QUERY), $parameters);
        $extraOptions = $parameters['extra_options'] ?? null;
        $extraOptions = is_string($extraOptions) ? json_decode((string) base64_decode($extraOptions, true), true) : null;

        return is_array($extraOptions) ? $extraOptions : [];
    }
}
