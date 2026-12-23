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

namespace Sylius\Component\Grid\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * The types of the "Sylius\Grid" namespace keep their former "Sylius\Component\Grid" name until 2.0.
 */
final class LegacyNamesTest extends TestCase
{
    #[Test]
    #[DataProvider('provideLegacyNames')]
    public function it_resolves_the_legacy_name_to_the_new_type(string $legacyName, string $name): void
    {
        self::assertTrue(self::typeExists($name), $name);
        self::assertTrue(self::typeExists($legacyName), $legacyName);
        self::assertSame($name, (new \ReflectionClass($legacyName))->getName());
    }

    #[Test]
    #[RunInSeparateProcess]
    public function it_loads_the_new_types_from_their_legacy_names(): void
    {
        foreach (self::provideLegacyNames() as [$legacyName, $name]) {
            self::assertTrue(self::typeExists($legacyName), $legacyName);
            self::assertSame($name, (new \ReflectionClass($legacyName))->getName());
        }
    }

    #[Test]
    #[DataProvider('provideLegacyNames')]
    public function it_has_a_legacy_name_for_each_new_type(string $legacyName): void
    {
        $path = \dirname(__DIR__) . '/src/' . str_replace('\\', '/', substr($legacyName, \strlen('Sylius\\Component\\Grid\\'))) . '.php';

        self::assertFileExists($path);
    }

    /** @return iterable<string, array{string, string}> */
    public static function provideLegacyNames(): iterable
    {
        $directory = \dirname(__DIR__, 2) . '/src';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ('php' !== $file->getExtension()) {
                continue;
            }

            $relativeName = str_replace('/', '\\', substr($file->getPathname(), \strlen($directory) + 1, -4));

            yield $relativeName => ['Sylius\\Component\\Grid\\' . $relativeName, 'Sylius\\Grid\\' . $relativeName];
        }
    }

    private static function typeExists(string $name): bool
    {
        return class_exists($name) || interface_exists($name) || trait_exists($name) || enum_exists($name);
    }
}
