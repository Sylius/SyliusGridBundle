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

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Sylius\Component\Grid\Tui\HtmlText;

#[CoversClass(HtmlText::class)]
final class HtmlTextTest extends TestCase
{
    #[Test]
    public function it_reads_the_text_of_the_html_on_one_line(): void
    {
        self::assertSame('Jurassic Park by Michael Crichton', HtmlText::toText("<strong>Jurassic Park</strong><br>by\n  Michael&nbsp;Crichton"));
    }

    #[Test]
    public function it_drops_the_control_characters_a_terminal_would_run(): void
    {
        self::assertSame('Ada ]0;title [31mLovelace', HtmlText::toText("Ada\e]0;title\x07\e[31mLovelace"));
        self::assertSame('[2Jada', HtmlText::toText("<img src=\"/ada.png\" alt=\"\e[2Jada\">"));
    }

    #[Test]
    public function it_reads_an_image_as_its_alternative_text(): void
    {
        self::assertSame('Ada Lovelace', HtmlText::toText('<img src="/avatars/ada.png" alt="Ada Lovelace">'));
    }

    #[Test]
    public function it_reads_an_image_without_alternative_text_as_the_name_of_its_file(): void
    {
        self::assertSame('ada lovelace.png', HtmlText::toText('<img src="/avatars/ada%20lovelace.png?v=2" alt="">'));
    }

    #[Test]
    public function it_reads_a_background_image_as_the_name_of_its_file_without_the_prefix_of_its_upload(): void
    {
        // The avatar of Bootstrap Admin UI, with a name from the OrignameNamer of VichUploader
        $html = '<span class="sylius avatar img-thumbnail" style="background-image: url(/avatars/speakers/6b0e9d144272a_julien-jacottet.png)"></span>';

        self::assertSame('julien-jacottet.png', HtmlText::toText($html));
    }

    #[Test]
    public function it_reads_several_images_once_each(): void
    {
        self::assertSame('ada.png, grace.png', HtmlText::toText('<img src="/ada.png"><img src="/grace.png"><img src="/ada.png">'));
    }

    #[Test]
    public function it_reads_nothing_for_an_icon_or_an_inline_image(): void
    {
        self::assertSame('', HtmlText::toText('<span class="avatar"><svg viewBox="0 0 24 24"><path d="M12 2"/></svg></span>'));
        self::assertSame('', HtmlText::toText('<img src="data:image/png;base64,iVBORw0KGgo=">'));
    }
}
