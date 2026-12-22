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

namespace Sylius\Bundle\GridBundle\Tests\Functional\Command;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Tui\Tui;

final class StubGridTuiTest extends KernelTestCase
{
    #[Test]
    public function it_informs_symfony_tui_is_not_installed(): void
    {
        if (class_exists(Tui::class)) {
            self::markTestSkipped('The symfony/tui package is installed.');
        }

        $tester = new CommandTester((new Application(self::bootKernel()))->find('sylius:grid:tui'));

        $tester->execute([]);

        $this->assertStringContainsString('To run command you need the "Symfony TUI component"', $tester->getDisplay());
        $this->assertStringContainsString('composer require symfony/tui --dev', $tester->getDisplay());
    }
}
