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

namespace Sylius\Component\Grid\Tests\Unit\Tui;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Tui\Event\FormSubmitEvent;
use Sylius\Component\Grid\Tui\FormInput;
use Sylius\Component\Grid\Tui\Widget\FormWidget;
use Symfony\Component\Tui\Render\RenderContext;
use Symfony\Component\Tui\Tui;

final class FormWidgetTest extends TestCase
{
    private const SPEAKERS = [
        ['label' => 'Ada Lovelace', 'value' => '1'],
        ['label' => 'Grace Hopper', 'value' => '2'],
        ['label' => 'Margaret Hamilton', 'value' => '3'],
    ];

    protected function setUp(): void
    {
        if (!class_exists(Tui::class)) {
            self::markTestSkipped('The symfony/tui package is not installed.');
        }
    }

    #[Test]
    public function it_searches_the_choices_of_an_autocomplete_input(): void
    {
        $widget = (new FormWidget())->setInputs([$this->speakerInput()], 'New talk');

        foreach (['h', 'a', 'm'] as $letter) {
            $widget->handleInput($letter);
        }

        self::assertSame(['speakers.0' => '3'], $widget->getValues());
        self::assertStringContainsString('‹ Margaret Hamilton ›  ⌕ ham (1 found)', $this->render($widget));

        // Backspace widens the search and takes its first choice, the arrows move among what it finds
        $widget->handleInput("\x7f");
        $widget->handleInput("\x7f");

        self::assertSame(['speakers.0' => '2'], $widget->getValues());

        $widget->handleInput("\e[C");

        self::assertSame(['speakers.0' => '3'], $widget->getValues());
        self::assertStringContainsString('⌕ h (2 found)', $this->render($widget));
    }

    #[Test]
    public function it_submits_the_choice_found(): void
    {
        $submitted = null;
        $widget = (new FormWidget())->setInputs([$this->speakerInput()]);
        $widget->onSubmit(static function (FormSubmitEvent $event) use (&$submitted): void {
            $submitted = $event->getValues();
        });

        $widget->handleInput('grace');
        $widget->handleInput("\r");

        self::assertSame(['speakers.0' => '2'], $submitted);
    }

    #[Test]
    public function it_shows_the_error_of_a_search_and_keeps_running(): void
    {
        $widget = (new FormWidget())->setInputs([
            new FormInput('speaker', 'Speaker', ['speaker'], '', FormInput::CHOICE, '', search: static fn (string $query): array => 'a' === $query ? throw new \RuntimeException("Access\e[2J denied") : self::SPEAKERS),
        ]);

        $widget->handleInput('a');

        self::assertStringContainsString('⚠ Access [2J denied', $this->render($widget));

        $widget->handleInput('d');

        self::assertStringNotContainsString('⚠', $this->render($widget));
        self::assertSame(['speaker' => '1'], $widget->getValues());
    }

    #[Test]
    public function it_takes_a_pasted_text_on_one_line(): void
    {
        $widget = (new FormWidget())->setInputs([new FormInput('email', 'Email', ['email'], '', FormInput::TEXT, '')]);

        $widget->handleInput("\e[200~ada@example.com\n\e[201~");

        self::assertSame(['email' => 'ada@example.com'], $widget->getValues());
    }

    #[Test]
    public function it_moves_among_choices_with_an_empty_one_of_their_own(): void
    {
        $widget = (new FormWidget())->setInputs([
            new FormInput('state', 'State', ['state'], '', FormInput::CHOICE, '', [['label' => 'All', 'value' => ''], ['label' => 'Draft', 'value' => 'draft']]),
        ]);

        $widget->handleInput("\e[C");
        self::assertSame(['state' => 'draft'], $widget->getValues());

        $widget->handleInput("\e[C");
        self::assertSame(['state' => ''], $widget->getValues());
    }

    #[Test]
    public function it_drops_the_control_characters_of_the_values_it_shows(): void
    {
        $widget = (new FormWidget())->setInputs([
            new FormInput('text', 'Text', ['text'], '', FormInput::TEXT, "a\e]52;c;AAAA\x07"),
            new FormInput('choice', 'Choice', ['choice'], '', FormInput::CHOICE, "b\e]52;c;AAAA\x07"),
        ]);

        self::assertStringNotContainsString("\e]52", implode("\n", $widget->render(new RenderContext(100, 10))));
        self::assertSame("b\e]52;c;AAAA\x07", $widget->getValues()['choice']);
    }

    private function speakerInput(): FormInput
    {
        return new FormInput(
            'speakers',
            'Speakers',
            ['speakers', '0'],
            '#1',
            FormInput::CHOICE,
            '',
            search: static fn (string $query): array => array_values(array_filter(
                self::SPEAKERS,
                static fn (array $choice): bool => str_contains(mb_strtolower($choice['label']), mb_strtolower($query)),
            )),
            entry: 'speakers.0',
        );
    }

    private function render(FormWidget $widget): string
    {
        return implode("\n", array_map(static fn (string $line): string => (string) preg_replace('/\e\[[0-9;]*m/', '', $line), $widget->render(new RenderContext(100, 10))));
    }
}
