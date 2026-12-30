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

namespace Sylius\Grid\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * A stub of the "sylius_test_html_attribute" function of sylius/twig-extra, which renders nothing: the grid themes call it,
 * so they must not fail without sylius/twig-extra. It is registered only when sylius/twig-extra does not register it
 * (see RegisterTestHtmlAttributeExtensionPass).
 *
 * @internal
 */
final class StubTestHtmlAttributeExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('sylius_test_html_attribute', static fn (string $name, mixed $value = null): string => ''),
        ];
    }
}

if (!class_exists(\Sylius\Component\Grid\Twig\StubTestHtmlAttributeExtension::class, false)) {
    class_alias(StubTestHtmlAttributeExtension::class, \Sylius\Component\Grid\Twig\StubTestHtmlAttributeExtension::class);
}
