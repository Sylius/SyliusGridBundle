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

namespace Sylius\Component\Grid\Tests\Unit\Twig;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Twig\StubTestHtmlAttributeExtension;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

#[CoversClass(StubTestHtmlAttributeExtension::class)]
final class StubTestHtmlAttributeExtensionTest extends TestCase
{
    #[Test]
    public function it_renders_nothing(): void
    {
        $twig = new Environment(new ArrayLoader([
            'row.html.twig' => '<tr {{ sylius_test_html_attribute("row") }} {{ sylius_test_html_attribute("resource-id", 42) }} {{ sylius_test_html_attribute("resource-id", {book: 1, author: 2}) }}>',
        ]));
        $twig->addExtension(new StubTestHtmlAttributeExtension());

        self::assertSame('<tr   >', $twig->render('row.html.twig'));
    }
}
