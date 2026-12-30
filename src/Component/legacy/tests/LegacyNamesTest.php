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
 * The types of the "Sylius\Grid" namespace keep their former "Sylius\Component\Grid" and "Sylius\Bundle\GridBundle" names until 2.0.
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
    public function it_has_a_stub_for_each_legacy_name(): void
    {
        $legacyNames = array_column(iterator_to_array(self::provideLegacyNames(), false), 0);

        self::assertNotEmpty($legacyNames);
        foreach ($legacyNames as $legacyName) {
            self::assertFileExists(self::getStubPath($legacyName));
        }
    }

    #[Test]
    public function it_only_keeps_stubs_and_deprecated_types_in_the_bundle_namespace(): void
    {
        $legacyNames = array_column(iterator_to_array(self::provideLegacyNames(), false), 0);

        foreach (self::findPhpFiles(\dirname(__DIR__, 3) . '/Bundle') as $relativeName) {
            if (preg_match('#^(Tests|Doctrine\\\\PHPCRODM|Grid\\\\(AbstractGrid|GridInterface|ResourceAwareGridInterface)$)#', $relativeName)) {
                continue;
            }

            self::assertContains('Sylius\\Bundle\\GridBundle\\' . $relativeName, $legacyNames);
        }
    }

    #[Test]
    public function it_has_a_legacy_name_for_each_stub_of_the_component(): void
    {
        $legacyNames = array_column(iterator_to_array(self::provideLegacyNames(), false), 0);

        foreach (self::findPhpFiles(\dirname(__DIR__) . '/src') as $relativeName) {
            self::assertContains('Sylius\\Component\\Grid\\' . $relativeName, $legacyNames);
        }
    }

    /**
     * Reads the legacy names from the class_alias() calls of the new types.
     *
     * @return iterable<string, array{string, string}>
     */
    public static function provideLegacyNames(): iterable
    {
        $directory = \dirname(__DIR__, 2) . '/src';

        foreach (self::findPhpFiles($directory) as $relativeName) {
            $code = (string) file_get_contents($directory . '/' . str_replace('\\', '/', $relativeName) . '.php');
            preg_match_all('#class_alias\(\w+::class, \\\\([\w\\\\]+)::class\)#', $code, $matches);

            foreach ($matches[1] as $legacyName) {
                yield $legacyName => [$legacyName, 'Sylius\\Grid\\' . $relativeName];
            }
        }
    }

    private static function getStubPath(string $legacyName): string
    {
        $directories = [
            'Sylius\\Component\\Grid\\' => \dirname(__DIR__) . '/src/',
            'Sylius\\Bundle\\GridBundle\\' => \dirname(__DIR__, 3) . '/Bundle/',
        ];

        foreach ($directories as $namespace => $directory) {
            if (str_starts_with($legacyName, $namespace)) {
                return $directory . str_replace('\\', '/', substr($legacyName, \strlen($namespace))) . '.php';
            }
        }

        self::fail(\sprintf('Unexpected legacy name "%s".', $legacyName));
    }

    /** @return iterable<string> the names of the files, relative to the namespace of the directory */
    private static function findPhpFiles(string $directory): iterable
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS));

        foreach ($files as $file) {
            if ('php' === $file->getExtension()) {
                yield str_replace('/', '\\', substr($file->getPathname(), \strlen($directory) + 1, -4));
            }
        }
    }

    private static function typeExists(string $name): bool
    {
        return class_exists($name) || interface_exists($name) || trait_exists($name) || enum_exists($name);
    }
}
