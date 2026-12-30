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

namespace Standalone;

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Standalone\Controller\BookController;
use Standalone\Controller\PlanetController;
use Sylius\Grid\Symfony\SyliusGridBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new SyliusGridBundle();

        // The optional packages are also removed, to check that sylius/grid only needs its own requirements
        if (self::hasOptionalPackages()) {
            yield new TwigBundle();
            yield new DoctrineBundle();
        }
    }

    public static function hasOptionalPackages(): bool
    {
        return class_exists(TwigBundle::class) && class_exists(DoctrineBundle::class);
    }

    public function getProjectDir(): string
    {
        return \dirname(__DIR__);
    }

    private function configureContainer(ContainerConfigurator $container): void
    {
        $services = $container->services()->defaults()->autowire()->autoconfigure();
        $services->load('Standalone\\Data\\', __DIR__ . '/Data/');
        $services->load('Standalone\\Grid\\', __DIR__ . '/Grid/');
        $services->set(PlanetController::class)->tag('controller.service_arguments');

        $container->extension('framework', [
            'secret' => 'standalone',
            'test' => true,
            'default_locale' => 'en',
        ]);

        if (!self::hasOptionalPackages()) {
            return;
        }

        $services->set(BookController::class)->tag('controller.service_arguments');

        $container->extension('framework', [
            'csrf_protection' => ['enabled' => true],
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
        ]);
        $container->extension('doctrine', [
            'dbal' => ['url' => 'sqlite:///%kernel.project_dir%/var/standalone.db'],
            'orm' => [
                'mappings' => [
                    'Standalone' => [
                        'type' => 'attribute',
                        'dir' => '%kernel.project_dir%/src/Entity',
                        'prefix' => 'Standalone\\Entity',
                    ],
                ],
            ],
        ]);
    }

    private function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('planets', '/planets')->controller(PlanetController::class);
        $routes->add('books', '/books')->controller(BookController::class);
        $routes->add('book_delete', '/books/{id}/delete')->controller(BookController::class)->methods(['DELETE']);
    }
}
