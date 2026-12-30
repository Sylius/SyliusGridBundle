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

namespace Standalone\Tests;

use Composer\InstalledVersions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * These tests also run without the optional packages.
 */
final class PlanetTest extends WebTestCase
{
    #[Test]
    public function it_runs_without_the_bundle_package(): void
    {
        self::assertFalse(InstalledVersions::isInstalled('sylius/grid-bundle'));
    }

    /** @param array<string, string> $arguments */
    #[Test]
    #[TestWith(['lint:container'])]
    #[TestWith(['sylius:debug:grid', ['grid' => 'planet']])]
    public function it_runs_the_commands(string $command, array $arguments = []): void
    {
        $tester = new CommandTester((new Application(self::bootKernel()))->find($command));

        self::assertSame(0, $tester->execute($arguments), $tester->getDisplay());
    }

    #[Test]
    public function it_gets_the_data_of_a_grid_from_a_provider(): void
    {
        $client = self::createClient();

        $client->request('GET', '/planets');

        self::assertResponseIsSuccessful();
        self::assertSame('[{"name":"Mercury"},{"name":"Venus"}]', $client->getResponse()->getContent());
    }
}
