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

namespace Sylius\Grid\Tests\Unit\Symfony\DependencyInjection\Compiler;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractCompilerPassTestCase;
use PHPUnit\Framework\Attributes\Test;
use Sylius\Component\Grid\View\GridViewFactoryInterface as LegacyGridViewFactoryInterface;
use Sylius\Grid\Data\DataProviderInterface;
use Sylius\Grid\Data\DataSourceProvider;
use Sylius\Grid\Data\DataSourceProviderInterface;
use Sylius\Grid\DefaultGrid\DefaultGridActionsResolverInterface;
use Sylius\Grid\Provider\ArrayGridProvider;
use Sylius\Grid\Storage\FilterStorageInterface;
use Sylius\Grid\Symfony\DependencyInjection\Compiler\RegisterLegacyServiceAliasesPass;
use Sylius\Grid\Symfony\Form\Type\Filter\DateFilterType;
use Sylius\Grid\Symfony\SyliusGridBundle;
use Sylius\Grid\View\GridViewFactoryInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;

final class RegisterLegacyServiceAliasesPassTest extends AbstractCompilerPassTestCase
{
    private const LEGACY_DATA_SOURCE_PROVIDER = 'Sylius\\Component\\Grid\\Data\\DataSourceProviderInterface';

    private const LEGACY_VIEW_FACTORY = 'Sylius\\Component\\Grid\\View\\GridViewFactoryInterface';

    private const LEGACY_ACTIONS_RESOLVER = 'Sylius\\Component\\Grid\\DefaultGrid\\DefaultGridActionsResolverInterface';

    private const LEGACY_FILTER_STORAGE = 'Sylius\\Bundle\\GridBundle\\Storage\\FilterStorageInterface';

    #[Test]
    public function it_registers_a_deprecated_legacy_alias_for_the_services_named_after_a_grid_type(): void
    {
        $this->setDefinition('sylius.grid.data_provider', new Definition());
        $this->container->setAlias(DataProviderInterface::class, 'sylius.grid.data_provider')->setPublic(true);
        $this->setDefinition(ArrayGridProvider::class, new Definition());

        $this->compile();

        $alias = $this->container->getAlias('Sylius\\Component\\Grid\\Data\\DataProviderInterface');
        self::assertSame(DataProviderInterface::class, (string) $alias);
        self::assertTrue($alias->isPublic());
        self::assertTrue($alias->isDeprecated());

        $alias = $this->container->getAlias('Sylius\\Component\\Grid\\Provider\\ArrayGridProvider');
        self::assertSame(ArrayGridProvider::class, (string) $alias);
        self::assertTrue($alias->isDeprecated());
    }

    #[Test]
    public function it_registers_a_deprecated_legacy_alias_for_the_services_named_after_a_former_bundle_class(): void
    {
        $this->setDefinition('sylius.grid.filter_storage', new Definition());
        $this->container->setAlias(FilterStorageInterface::class, 'sylius.grid.filter_storage')->setPublic(true);
        $this->setDefinition(DateFilterType::class, new Definition());

        $this->compile();

        $alias = $this->container->getAlias(self::LEGACY_FILTER_STORAGE);
        self::assertSame(FilterStorageInterface::class, (string) $alias);
        self::assertTrue($alias->isPublic());
        self::assertTrue($alias->isDeprecated());
        self::assertFalse($this->container->has('Sylius\\Component\\Grid\\Storage\\FilterStorageInterface'));

        $alias = $this->container->getAlias('Sylius\\Bundle\\GridBundle\\Form\\Type\\Filter\\DateFilterType');
        self::assertSame(DateFilterType::class, (string) $alias);
    }

    #[Test]
    public function it_points_an_alias_to_its_former_bundle_id_when_the_application_overrides_it(): void
    {
        $this->setDefinition('sylius.grid.filter_storage', new Definition());
        $this->container->setAlias(FilterStorageInterface::class, 'sylius.grid.filter_storage');
        $this->container->setParameter(RegisterLegacyServiceAliasesPass::BUNDLE_ALIASES_PARAMETER, [
            FilterStorageInterface::class => 'sylius.grid.filter_storage',
        ]);
        $this->setDefinition('app.filter_storage', new Definition());
        $this->container->setAlias(self::LEGACY_FILTER_STORAGE, 'app.filter_storage');

        $this->compile();

        $this->assertContainerBuilderHasAlias(FilterStorageInterface::class, self::LEGACY_FILTER_STORAGE);
    }

    #[Test]
    public function it_registers_an_alias_with_the_new_name_for_the_services_registered_with_their_legacy_name(): void
    {
        $this->setDefinition('app.grid.actions_resolver', new Definition(\stdClass::class));
        $this->container->setAlias(self::LEGACY_ACTIONS_RESOLVER, 'app.grid.actions_resolver');

        $this->compile();

        $alias = $this->container->getAlias(DefaultGridActionsResolverInterface::class);
        self::assertSame(self::LEGACY_ACTIONS_RESOLVER, (string) $alias);
        self::assertFalse($alias->isDeprecated());
        self::assertFalse($this->container->getAlias(self::LEGACY_ACTIONS_RESOLVER)->isDeprecated());
    }

    #[Test]
    public function it_keeps_both_ids_when_they_are_registered(): void
    {
        $this->setDefinition(ArrayGridProvider::class, new Definition(ArrayGridProvider::class));
        $this->setDefinition('Sylius\\Component\\Grid\\Provider\\ArrayGridProvider', new Definition(\stdClass::class));

        $this->compile();

        $this->assertContainerBuilderHasService(ArrayGridProvider::class, ArrayGridProvider::class);
        $this->assertContainerBuilderHasService('Sylius\\Component\\Grid\\Provider\\ArrayGridProvider', \stdClass::class);
    }

    #[Test]
    public function it_points_a_bundle_alias_to_its_legacy_id_when_the_application_overrides_it(): void
    {
        $this->givenTheBundleViewFactoryAliases();
        $this->container->setAlias(self::LEGACY_VIEW_FACTORY, 'app.view_factory');

        $this->compile();

        $this->assertContainerBuilderHasAlias(GridViewFactoryInterface::class, self::LEGACY_VIEW_FACTORY);
        $this->assertContainerBuilderHasAlias(self::LEGACY_VIEW_FACTORY, 'app.view_factory');
        self::assertTrue($this->container->getAlias(GridViewFactoryInterface::class)->isPublic());
    }

    #[Test]
    public function it_keeps_a_bundle_alias_that_the_application_overrides_with_the_new_id(): void
    {
        $this->givenTheBundleViewFactoryAliases();
        $this->container->setAlias(self::LEGACY_VIEW_FACTORY, 'app.view_factory');
        $this->container->setAlias(GridViewFactoryInterface::class, 'app.other_view_factory');

        $this->compile();

        $this->assertContainerBuilderHasAlias(GridViewFactoryInterface::class, 'app.other_view_factory');
        $this->assertContainerBuilderHasAlias(self::LEGACY_VIEW_FACTORY, 'app.view_factory');
    }

    #[Test]
    public function it_keeps_a_bundle_alias_when_the_application_points_the_legacy_id_to_it(): void
    {
        $this->givenTheBundleViewFactoryAliases();
        $this->container->setAlias(self::LEGACY_VIEW_FACTORY, GridViewFactoryInterface::class);

        $this->compile();

        $this->assertContainerBuilderHasAlias(GridViewFactoryInterface::class, 'sylius.grid.view_factory');
        $this->assertContainerBuilderHasAlias(self::LEGACY_VIEW_FACTORY, GridViewFactoryInterface::class);
    }

    #[Test]
    public function it_ignores_the_other_services(): void
    {
        $this->setDefinition('sylius.grid.data_provider', new Definition());
        $this->setDefinition('App\\Grid\\BookGrid', new Definition());

        $this->compile();

        self::assertFalse($this->container->has('Sylius\\Component\\Grid\\App\\Grid\\BookGrid'));
        self::assertFalse($this->container->hasAlias('App\\Grid\\BookGrid'));
    }

    #[Test]
    public function it_lets_the_applications_decorate_a_service_kept_under_its_legacy_id(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(self::LEGACY_DATA_SOURCE_PROVIDER, new Definition(DataSourceProvider::class));
        $container->setAlias(DataSourceProviderInterface::class, self::LEGACY_DATA_SOURCE_PROVIDER);
        $container->setAlias('sylius.grid.data_source_provider', self::LEGACY_DATA_SOURCE_PROVIDER)->setPublic(true);
        $container->setAlias('app.new_name', DataSourceProviderInterface::class)->setPublic(true);
        $container->setDefinition('app.data_source_provider', (new Definition(\stdClass::class))->setDecoratedService(self::LEGACY_DATA_SOURCE_PROVIDER));

        $this->compileWithThePass($container);

        self::assertSame(\stdClass::class, $container->findDefinition('sylius.grid.data_source_provider')->getClass());
        self::assertSame(\stdClass::class, $container->findDefinition('app.new_name')->getClass());
    }

    #[Test]
    public function it_finds_an_optional_service_registered_by_an_application_with_its_legacy_name(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('app.grid.actions_resolver', new Definition(\ArrayObject::class))->setPublic(true);
        $container->setAlias(self::LEGACY_ACTIONS_RESOLVER, 'app.grid.actions_resolver');
        $container->setDefinition('sylius_grid.default_grid_provider', (new Definition(\ArrayObject::class))
            ->setArguments([new Reference(DefaultGridActionsResolverInterface::class, ContainerInterface::NULL_ON_INVALID_REFERENCE)])
            ->setPublic(true));

        $this->compileWithThePass($container);

        $argument = $container->getDefinition('sylius_grid.default_grid_provider')->getArgument(0);
        self::assertInstanceOf(Reference::class, $argument);
        self::assertSame('app.grid.actions_resolver', (string) $argument);
    }

    #[Test]
    public function it_applies_the_decorators_of_a_legacy_id_to_the_new_one(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('sylius.grid.view_factory', new Definition(\ArrayObject::class));
        $container->setAlias(GridViewFactoryInterface::class, 'sylius.grid.view_factory');
        $container->setAlias('app.new_name', GridViewFactoryInterface::class)->setPublic(true);
        $container->setAlias('app.legacy_name', self::LEGACY_VIEW_FACTORY)->setPublic(true);
        $container->setDefinition('app.view_factory', (new Definition(\stdClass::class))->setDecoratedService(self::LEGACY_VIEW_FACTORY));

        $this->compileWithThePass($container);

        self::assertSame(\stdClass::class, $container->findDefinition('app.new_name')->getClass());
        self::assertSame(\stdClass::class, $container->findDefinition('app.legacy_name')->getClass());
    }

    #[Test]
    public function it_applies_the_bindings_of_a_legacy_type_to_the_new_one(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('app.view_factory', new Definition(\stdClass::class))->setPublic(true);
        $container->setDefinition('app.consumer', (new Definition(ViewFactoryConsumer::class))
            ->setAutowired(true)
            ->setPublic(true)
            ->setBindings([self::LEGACY_VIEW_FACTORY => new Reference('app.view_factory')]));

        $this->compileWithThePass($container);

        $argument = $container->getDefinition('app.consumer')->getArgument(0);
        self::assertInstanceOf(Reference::class, $argument);
        self::assertSame('app.view_factory', (string) $argument);
    }

    #[Test]
    public function it_lets_the_other_passes_find_and_override_the_legacy_ids(): void
    {
        $container = new ContainerBuilder();
        (new SyliusGridBundle())->build($container);
        $container->setParameter('kernel.bundles', []);
        $this->givenTheBundleViewFactoryAliasesIn($container);
        $container->addCompilerPass(new class(self::LEGACY_VIEW_FACTORY) implements CompilerPassInterface {
            public function __construct(private readonly string $legacyId)
            {
            }

            public function process(ContainerBuilder $container): void
            {
                $container->setParameter('found', $container->hasAlias($this->legacyId));
                $container->setAlias($this->legacyId, 'app.view_factory');
            }
        });

        foreach ($container->getCompilerPassConfig()->getBeforeOptimizationPasses() as $pass) {
            if ($pass instanceof RegisterLegacyServiceAliasesPass || (new \ReflectionClass($pass))->isAnonymous()) {
                $pass->process($container);
            }
        }

        self::assertTrue($container->getParameter('found'));
        self::assertSame(self::LEGACY_VIEW_FACTORY, (string) $container->getAlias(GridViewFactoryInterface::class));
    }

    #[Test]
    public function it_removes_the_legacy_alias_of_a_service_removed_by_another_pass(): void
    {
        $this->givenTheBundleViewFactoryAliases();
        $pass = new RegisterLegacyServiceAliasesPass();
        $pass->process($this->container);
        $this->container->removeAlias(GridViewFactoryInterface::class);

        $pass->process($this->container);

        self::assertFalse($this->container->has(self::LEGACY_VIEW_FACTORY));
        self::assertFalse($this->container->has(GridViewFactoryInterface::class));
    }

    #[Test]
    public function it_removes_the_new_alias_of_a_service_registered_with_its_legacy_name_and_removed_by_another_pass(): void
    {
        $this->container->setDefinition(self::LEGACY_DATA_SOURCE_PROVIDER, new Definition());
        $pass = new RegisterLegacyServiceAliasesPass();
        $pass->process($this->container);
        $this->container->removeDefinition(self::LEGACY_DATA_SOURCE_PROVIDER);

        $pass->process($this->container);

        self::assertFalse($this->container->has(self::LEGACY_DATA_SOURCE_PROVIDER));
        self::assertFalse($this->container->has(DataSourceProviderInterface::class));
    }

    #[Test]
    public function it_applies_the_decorators_of_a_new_id_to_the_service_kept_under_its_legacy_id(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition(self::LEGACY_DATA_SOURCE_PROVIDER, new Definition(\ArrayObject::class));
        $container->setAlias(DataSourceProviderInterface::class, self::LEGACY_DATA_SOURCE_PROVIDER);
        $container->setAlias('sylius.grid.data_source_provider', self::LEGACY_DATA_SOURCE_PROVIDER)->setPublic(true);
        $container->setDefinition('app.data_source_provider', (new Definition(\stdClass::class))->setDecoratedService(DataSourceProviderInterface::class));

        $this->compileWithThePass($container);

        self::assertSame(\stdClass::class, $container->findDefinition('sylius.grid.data_source_provider')->getClass());
    }

    #[Test]
    public function it_gives_the_same_target_to_the_legacy_alias_of_an_argument(): void
    {
        $this->setDefinition('app.view_factory', new Definition());
        $this->container->registerAliasForArgument('app.view_factory', GridViewFactoryInterface::class, 'book view factory');

        $this->compile();

        $this->assertContainerBuilderHasAlias(self::LEGACY_VIEW_FACTORY . ' $bookViewFactory', 'app.view_factory');
    }

    #[Test]
    public function it_applies_the_bindings_of_a_new_type_to_the_legacy_one(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('app.view_factory', new Definition(\stdClass::class))->setPublic(true);
        $container->setDefinition('app.consumer', (new Definition(LegacyViewFactoryConsumer::class))
            ->setAutowired(true)
            ->setPublic(true)
            ->setBindings([GridViewFactoryInterface::class => new Reference('app.view_factory')]));

        $this->compileWithThePass($container);

        $argument = $container->getDefinition('app.consumer')->getArgument(0);
        self::assertInstanceOf(Reference::class, $argument);
        self::assertSame('app.view_factory', (string) $argument);
    }

    #[Test]
    public function it_gives_the_same_target_to_the_new_alias_of_an_argument(): void
    {
        $this->setDefinition('app.view_factory', new Definition());
        $this->container->setAlias(self::LEGACY_VIEW_FACTORY . ' $bookViewFactory', 'app.view_factory');

        $this->compile();

        $this->assertContainerBuilderHasAlias(GridViewFactoryInterface::class . ' $bookViewFactory', 'app.view_factory');
    }

    #[Test]
    public function it_pairs_the_aliases_of_the_arguments_typed_with_a_former_bundle_class(): void
    {
        $this->setDefinition('app.storage', new Definition());
        $this->container->setAlias(self::LEGACY_FILTER_STORAGE . ' $adminStorage', 'app.storage');
        $this->container->setAlias(FilterStorageInterface::class . ' $shopStorage', 'app.storage');

        $this->compile();

        $this->assertContainerBuilderHasAlias(FilterStorageInterface::class . ' $adminStorage', 'app.storage');
        $this->assertContainerBuilderHasAlias(self::LEGACY_FILTER_STORAGE . ' $shopStorage', 'app.storage');
    }

    protected function registerCompilerPass(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new RegisterLegacyServiceAliasesPass());
    }

    private function givenTheBundleViewFactoryAliases(): void
    {
        $this->givenTheBundleViewFactoryAliasesIn($this->container);
    }

    private function givenTheBundleViewFactoryAliasesIn(ContainerBuilder $container): void
    {
        $container->setDefinition('sylius.grid.view_factory', new Definition());
        $container->setDefinition('app.view_factory', new Definition());
        $container->setDefinition('app.other_view_factory', new Definition());
        $container->setAlias(GridViewFactoryInterface::class, 'sylius.grid.view_factory')->setPublic(true);
        $container->setParameter(RegisterLegacyServiceAliasesPass::BUNDLE_ALIASES_PARAMETER, [
            GridViewFactoryInterface::class => 'sylius.grid.view_factory',
        ]);
    }

    /** Compiles with all the passes of Symfony, which the parent test case disables. */
    private function compileWithThePass(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new RegisterLegacyServiceAliasesPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -1024);
        $container->compile();
    }
}

final class ViewFactoryConsumer
{
    public function __construct(public readonly GridViewFactoryInterface $viewFactory)
    {
    }
}

final class LegacyViewFactoryConsumer
{
    public function __construct(public readonly LegacyGridViewFactoryInterface $viewFactory)
    {
    }
}
