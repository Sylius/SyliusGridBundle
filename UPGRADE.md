## UPGRADE FOR `1.17.x`

### FROM `1.16.x` TO `1.17.x`

### Grid namespace

The Grid component has moved from the `Sylius\Component\Grid` namespace to `Sylius\Grid`,
as SyliusResourceBundle did with `Sylius\Resource`. The bundle's classes have moved there too, see below.

| Before                    | After           |
|---------------------------|-----------------|
| `Sylius\Component\Grid\*` | `Sylius\Grid\*` |

The previous names are kept as aliases, so no changes are required. They will be removed in 2.0:

- the classes, interfaces, traits and enums of `Sylius\Component\Grid` can still be used, extended and implemented;
- the attributes of `Sylius\Component\Grid\Attribute`, such as `#[AsFilter]` or `#[AsGrid]`, are still autoconfigured;
- the service ids named after a class of `Sylius\Component\Grid`, such as `Sylius\Component\Grid\Data\DataProviderInterface`,
  are kept as deprecated aliases, so the services autowired with the previous names still work;
- the services registered by an application with an id of `Sylius\Component\Grid`, such as
  `Sylius\Component\Grid\DefaultGrid\DefaultGridActionsResolverInterface`, are still used by the bundle;
- decorating one of these ids, or binding one of these types with `bind`, also applies to the new names;
- overriding one of these ids, such as `Sylius\Component\Grid\View\GridViewFactoryInterface`, also overrides the alias
  named after the new class, unless the application overrides that alias too.

The services whose id is a class name keep their current id, with an alias named after the new class:

| Current ID                                               | New alias                                      |
|----------------------------------------------------------|------------------------------------------------|
| `Sylius\Component\Grid\Data\DataSourceProviderInterface` | `Sylius\Grid\Data\DataSourceProviderInterface` |
| `Sylius\Component\Grid\Data\Provider`                    | `Sylius\Grid\Data\Provider`                    |
| `Sylius\Component\Grid\Filter\NumericRangeFilter`        | `Sylius\Grid\Filter\NumericRangeFilter`        |

As for the service ids prefixed with `sylius_grid.`, the new aliases will become the services' ids in the next major version.
To decorate or override one of these services, keep targeting the current id until then.
Using these three ids does not trigger a deprecation, but their `Sylius\Component\Grid` names will be removed in 2.0 too.

We recommend replacing `Sylius\Component\Grid\` by `Sylius\Grid\` in your code.

### Bundle namespace

The classes of the bundle have moved into the component, in the `Sylius\Grid` namespace:

| Before                                                  | After                                       |
|---------------------------------------------------------|---------------------------------------------|
| `Sylius\Bundle\GridBundle\SyliusGridBundle`             | `Sylius\Grid\Symfony\SyliusGridBundle`      |
| `Sylius\Bundle\GridBundle\Command\*`                    | `Sylius\Grid\Symfony\Command\*`             |
| `Sylius\Bundle\GridBundle\Config\*`                     | `Sylius\Grid\Symfony\Config\*`              |
| `Sylius\Bundle\GridBundle\DependencyInjection\*`        | `Sylius\Grid\Symfony\DependencyInjection\*` |
| `Sylius\Bundle\GridBundle\Form\*`                       | `Sylius\Grid\Symfony\Form\*`                |
| `Sylius\Bundle\GridBundle\Maker\*`                      | `Sylius\Grid\Symfony\Maker\*`               |
| `Sylius\Bundle\GridBundle\Doctrine\DataSourceInterface` | `Sylius\Grid\Doctrine\DataSourceInterface`  |
| `Sylius\Bundle\GridBundle\Doctrine\DBAL\*`              | `Sylius\Grid\Doctrine\DBAL\*`               |
| `Sylius\Bundle\GridBundle\Doctrine\ORM\*`               | `Sylius\Grid\Doctrine\ORM\*`                |
| `Sylius\Bundle\GridBundle\FieldTypes\*`                 | `Sylius\Grid\FieldTypes\*`                  |
| `Sylius\Bundle\GridBundle\Parser\*`                     | `Sylius\Grid\Parser\*`                      |
| `Sylius\Bundle\GridBundle\Provider\*`                   | `Sylius\Grid\Provider\*`                    |
| `Sylius\Bundle\GridBundle\Registry\*`                   | `Sylius\Grid\Registry\*`                    |
| `Sylius\Bundle\GridBundle\Renderer\*`                   | `Sylius\Grid\Renderer\*`                    |
| `Sylius\Bundle\GridBundle\Storage\*`                    | `Sylius\Grid\Storage\*`                     |
| `Sylius\Bundle\GridBundle\Templating\*`                 | `Sylius\Grid\Templating\*`                  |
| `Sylius\Bundle\GridBundle\Twig\*`                       | `Sylius\Grid\Twig\*`                        |

The previous names of the classes are kept as aliases until 2.0, so most applications do not need any change:

- the bundle can still be registered as `Sylius\Bundle\GridBundle\SyliusGridBundle` in `config/bundles.php`;
- the service ids named after a class of the bundle, such as `Sylius\Bundle\GridBundle\Storage\FilterStorageInterface`,
  are kept as deprecated aliases: overriding or decorating them still works;
- `Sylius\Bundle\GridBundle\Form\Type\Filter\StringFilterType` still is the id of its service;
- the form type extensions of the filter types still apply when `getExtendedTypes()` returns the previous names,
  after the ones that return the new names, whatever their priorities.

`Sylius\Bundle\GridBundle\Form\Registry\FormTypeRegistryInterface`, that only extended the interface of the component,
is now an alias of `Sylius\Grid\Symfony\Form\Registry\FormTypeRegistryInterface`: a class cannot implement both anymore.

The classes that are deprecated without replacement stay in the `Sylius\Bundle\GridBundle` namespace until 2.0:
`Grid\AbstractGrid`, `Grid\GridInterface`, `Grid\ResourceAwareGridInterface` and `Doctrine\PHPCRODM\*`.

Some code compares class names, which aliases do not resolve. Check yours if it:

- looks for `Sylius\Bundle\GridBundle\SyliusGridBundle` in the values of the `kernel.bundles` parameter: use the `SyliusGridBundle` key instead;
- gets the Twig extensions by their class name, with `$twig->getExtension()`.

The configuration and the templates of the bundle have moved from `src/Bundle/Resources/config` and `src/Bundle/templates`
to `src/Component/config` and `src/Component/templates`. The `@SyliusGrid` Twig namespace has not changed, but the paths have. Update your application if it:

- imports a file of the bundle, such as `@SyliusGridBundle/Resources/config/services.php`: use `@SyliusGridBundle/config/services.php`;
- targets the templates of the bundle in the `@source` of its Tailwind CSS configuration.

#### Using sylius/grid without the bundle package

The bundle now works with the `sylius/grid` package only:

```bash
composer require sylius/grid
```

```php
// config/bundles.php
return [
    // ...
    Sylius\Grid\Symfony\SyliusGridBundle::class => ['all' => true],
];
```

Doctrine, Twig and the packages they need are optional: see the suggestions of the package.

The `Sylius\Bundle\GridBundle` namespace is only available when `sylius/grid-bundle` is installed. Without it:

- use the new names of the classes, such as `Sylius\Grid\Symfony\SyliusGridBundle`;
- the classes deprecated without replacement are not available, such as `AbstractGrid`: use the `#[AsGrid]` attribute;
- the Doctrine PHPCR ODM driver is not available.

### Grid builders

The grid builders have been moved into the Grid component, next to the builder interfaces moved in 1.16:

| Before                                                            | After                                                |
|-------------------------------------------------------------------|------------------------------------------------------|
| `Sylius\Bundle\GridBundle\Builder\Action\Action`                  | `Sylius\Grid\Builder\Action\Action`                  |
| `Sylius\Bundle\GridBundle\Builder\Action\ApplyTransitionAction`   | `Sylius\Grid\Builder\Action\ApplyTransitionAction`   |
| `Sylius\Bundle\GridBundle\Builder\Action\CreateAction`            | `Sylius\Grid\Builder\Action\CreateAction`            |
| `Sylius\Bundle\GridBundle\Builder\Action\DeleteAction`            | `Sylius\Grid\Builder\Action\DeleteAction`            |
| `Sylius\Bundle\GridBundle\Builder\Action\ShowAction`              | `Sylius\Grid\Builder\Action\ShowAction`              |
| `Sylius\Bundle\GridBundle\Builder\Action\UpdateAction`            | `Sylius\Grid\Builder\Action\UpdateAction`            |
| `Sylius\Bundle\GridBundle\Builder\ActionGroup\BulkActionGroup`    | `Sylius\Grid\Builder\ActionGroup\BulkActionGroup`    |
| `Sylius\Bundle\GridBundle\Builder\ActionGroup\ItemActionGroup`    | `Sylius\Grid\Builder\ActionGroup\ItemActionGroup`    |
| `Sylius\Bundle\GridBundle\Builder\ActionGroup\MainActionGroup`    | `Sylius\Grid\Builder\ActionGroup\MainActionGroup`    |
| `Sylius\Bundle\GridBundle\Builder\ActionGroup\SubItemActionGroup` | `Sylius\Grid\Builder\ActionGroup\SubItemActionGroup` |
| `Sylius\Bundle\GridBundle\Builder\Field\CallableField`            | `Sylius\Grid\Builder\Field\CallableField`            |
| `Sylius\Bundle\GridBundle\Builder\Field\DateTimeField`            | `Sylius\Grid\Builder\Field\DateTimeField`            |
| `Sylius\Bundle\GridBundle\Builder\Field\EnumField`                | `Sylius\Grid\Builder\Field\EnumField`                |
| `Sylius\Bundle\GridBundle\Builder\Field\Field`                    | `Sylius\Grid\Builder\Field\Field`                    |
| `Sylius\Bundle\GridBundle\Builder\Field\StringField`              | `Sylius\Grid\Builder\Field\StringField`              |
| `Sylius\Bundle\GridBundle\Builder\Field\TwigField`                | `Sylius\Grid\Builder\Field\TwigField`                |
| `Sylius\Bundle\GridBundle\Builder\Filter\BooleanFilter`           | `Sylius\Grid\Builder\Filter\BooleanFilter`           |
| `Sylius\Bundle\GridBundle\Builder\Filter\DateFilter`              | `Sylius\Grid\Builder\Filter\DateFilter`              |
| `Sylius\Bundle\GridBundle\Builder\Filter\EntityFilter`            | `Sylius\Grid\Builder\Filter\EntityFilter`            |
| `Sylius\Bundle\GridBundle\Builder\Filter\EnumFilter`              | `Sylius\Grid\Builder\Filter\EnumFilter`              |
| `Sylius\Bundle\GridBundle\Builder\Filter\ExistsFilter`            | `Sylius\Grid\Builder\Filter\ExistsFilter`            |
| `Sylius\Bundle\GridBundle\Builder\Filter\Filter`                  | `Sylius\Grid\Builder\Filter\Filter`                  |
| `Sylius\Bundle\GridBundle\Builder\Filter\MoneyFilter`             | `Sylius\Grid\Builder\Filter\MoneyFilter`             |
| `Sylius\Bundle\GridBundle\Builder\Filter\SelectFilter`            | `Sylius\Grid\Builder\Filter\SelectFilter`            |
| `Sylius\Bundle\GridBundle\Builder\Filter\StringFilter`            | `Sylius\Grid\Builder\Filter\StringFilter`            |

The previous classes are kept as deprecated aliases, so no changes are required. They will be removed in 2.0.

### Grid maker command

The grid maker command is now registered as `sylius:make:grid`, consistent with the other Sylius commands.
`make:grid` remains available as an alias, so no changes are required.

### Service ids

The bundle's service ids now have aliases prefixed with `sylius_grid.`, the bundle's alias, instead of `sylius.`.
The current ids still are the services' ids, so no changes are required.
The new aliases will become the services' ids in the next major version, and the current ids will be removed.

We recommend referencing the new aliases. To decorate or override one of these services, keep targeting the current id until then:
decorating a new alias only replaces the alias, so the services that inject the current id would not use your decorator.

| Current ID                                   | New alias                                     |
|----------------------------------------------|-----------------------------------------------|
| `sylius.form.type.grid_filter.boolean`       | `sylius_grid.form.type.filter.boolean`        |
| `sylius.form.type.grid_filter.date`          | `sylius_grid.form.type.filter.date`           |
| `sylius.form.type.grid_filter.entity`        | `sylius_grid.form.type.filter.entity`         |
| `sylius.form.type.grid_filter.enum`          | `sylius_grid.form.type.filter.enum`           |
| `sylius.form.type.grid_filter.exists`        | `sylius_grid.form.type.filter.exists`         |
| `sylius.form.type.grid_filter.money`         | `sylius_grid.form.type.filter.money`          |
| `sylius.form.type.grid_filter.numeric_range` | `sylius_grid.form.type.filter.numeric_range`  |
| `sylius.form.type.grid_filter.select`        | `sylius_grid.form.type.filter.select`         |
| `sylius.form.type.grid_filter.string`        | `sylius_grid.form.type.filter.string`         |
| `sylius.form_registry.grid_filter`           | `sylius_grid.form_registry.filter`            |
| `sylius.grid.action_options_parser`          | `sylius_grid.action_options_parser`           |
| `sylius.grid.array_grid_provider`            | `sylius_grid.array_grid_provider`             |
| `sylius.grid.array_to_definition_converter`  | `sylius_grid.array_to_definition_converter`   |
| `sylius.grid.bulk_action_renderer`           | `sylius_grid.bulk_action_renderer`            |
| `sylius.grid.bulk_action_renderer.twig`      | `sylius_grid.bulk_action_renderer.twig`       |
| `sylius.grid.chain_provider`                 | `sylius_grid.chain_provider`                  |
| `sylius.grid.configuration_extender`         | `sylius_grid.configuration_extender`          |
| `sylius.grid.configuration_removals_handler` | `sylius_grid.configuration_removals_handler`  |
| `sylius.grid.configuration_sorting_handler`  | `sylius_grid.configuration_sorting_handler`   |
| `sylius.grid.console.command.grid_debug`     | `sylius_grid.console.command.grid_debug`      |
| `sylius.grid.data_extractor`                 | `sylius_grid.data_extractor`                  |
| `sylius.grid.data_extractor.property_access` | `sylius_grid.data_extractor.property_access`  |
| `sylius.grid.data_provider`                  | `sylius_grid.data_provider`                   |
| `sylius.grid.data_source_provider`           | `sylius_grid.data_source_provider`            |
| `sylius.grid.expression_evaluator`           | `sylius_grid.expression_evaluator`            |
| `sylius.grid.expression_language`            | `sylius_grid.expression_language`             |
| `sylius.grid.expression_language.factory`    | `sylius_grid.expression_language.factory`     |
| `sylius.grid.expression_language.variables`  | `sylius_grid.expression_language.variables`   |
| `sylius.grid.field.validator`                | `sylius_grid.field.validator`                 |
| `sylius.grid.filter_storage`                 | `sylius_grid.filter_storage`                  |
| `sylius.grid.filter_storage.session`         | `sylius_grid.filter_storage.session`          |
| `sylius.grid.filters_applicator`             | `sylius_grid.filters_applicator`              |
| `sylius.grid.filters_criteria_resolver`      | `sylius_grid.filters_criteria_resolver`       |
| `sylius.grid.grid_registry`                  | `sylius_grid.grid_registry`                   |
| `sylius.grid.maker`                          | `sylius_grid.maker`                           |
| `sylius.grid.max_per_page_resolver`          | `sylius_grid.max_per_page_resolver`           |
| `sylius.grid.mutator_collection`             | `sylius_grid.mutator_collection`              |
| `sylius.grid.options_parser`                 | `sylius_grid.options_parser`                  |
| `sylius.grid.parameters_sanitizer`           | `sylius_grid.parameters_sanitizer`            |
| `sylius.grid.provider`                       | `sylius_grid.provider`                        |
| `sylius.grid.renderer`                       | `sylius_grid.renderer`                        |
| `sylius.grid.renderer.twig`                  | `sylius_grid.renderer.twig`                   |
| `sylius.grid.service_grid_provider`          | `sylius_grid.service_grid_provider`           |
| `sylius.grid.sorter`                         | `sylius_grid.sorter`                          |
| `sylius.grid.sorter.validator`               | `sylius_grid.sorter.validator`                |
| `sylius.grid.variables_resolver`             | `sylius_grid.variables_resolver`              |
| `sylius.grid.view_factory`                   | `sylius_grid.view_factory`                    |
| `sylius.grid_driver.doctrine.dbal`           | `sylius_grid.driver.doctrine.dbal`            |
| `sylius.grid_driver.doctrine.orm`            | `sylius_grid.driver.doctrine.orm`             |
| `sylius.grid_field.callable`                 | `sylius_grid.field_type.callable`             |
| `sylius.grid_field.datetime`                 | `sylius_grid.field_type.datetime`             |
| `sylius.grid_field.enum`                     | `sylius_grid.field_type.enum`                 |
| `sylius.grid_field.string`                   | `sylius_grid.field_type.string`               |
| `sylius.grid_field.twig`                     | `sylius_grid.field_type.twig`                 |
| `sylius.grid_filter.boolean`                 | `sylius_grid.filter.boolean`                  |
| `sylius.grid_filter.date`                    | `sylius_grid.filter.date`                     |
| `sylius.grid_filter.entity`                  | `sylius_grid.filter.entity`                   |
| `sylius.grid_filter.enum`                    | `sylius_grid.filter.enum`                     |
| `sylius.grid_filter.exists`                  | `sylius_grid.filter.exists`                   |
| `sylius.grid_filter.money`                   | `sylius_grid.filter.money`                    |
| `sylius.grid_filter.numeric_range`           | `sylius_grid.filter.numeric_range`            |
| `sylius.grid_filter.select`                  | `sylius_grid.filter.select`                   |
| `sylius.grid_filter.string`                  | `sylius_grid.filter.string`                   |
| `sylius.registry.grid_driver`                | `sylius_grid.registry.driver`                 |
| `sylius.registry.grid_field`                 | `sylius_grid.registry.field`                  |
| `sylius.registry.grid_filter`                | `sylius_grid.registry.filter`                 |
| `sylius.twig.extension.bulk_action_grid`     | `sylius_grid.twig.extension.bulk_action_grid` |
| `sylius.twig.extension.grid`                 | `sylius_grid.twig.extension.grid`             |

## UPGRADE FOR `1.16.x`

### FROM `1.16.2` TO `1.16.3`

### Expression builders

The Doctrine expression builders now bind the values they receive instead of putting them into the query:

| Driver          | Methods                           |
|-----------------|-----------------------------------|
| `doctrine/dbal` | `in()`, `notIn()`, `comparison()` |
| `doctrine/orm`  | `memberOf()`, `comparison()`      |

Grids configured with the built-in filters need no changes.
A custom filter that passed a query fragment as a value to one of these methods, such as a placeholder,
an already quoted literal or another field, has to pass the raw value instead:

```diff
- $expressionBuilder->in('state', [$connection->quote('new'), $connection->quote('paid')]);
+ $expressionBuilder->in('state', ['new', 'paid']);
```

To compare a field with a query fragment, restrict the data source with your own expression:

```diff
- $dataSource->restrict($expressionBuilder->comparison('o.createdAt', '<', 'o.updatedAt'));
+ $dataSource->restrict('o.createdAt < o.updatedAt');
```

### FROM `1.15.x` TO `1.16.x`

### Grid builder

A few classes & interfaces have been moved:

| Before                                                              | After                                                            |
|---------------------------------------------------------------------|------------------------------------------------------------------|
| `Sylius\Bundle\GridBundle\Builder\Action\ActionInterface`           | `Sylius\Component\Grid\Builder\Action\ActionInterface`           |
| `Sylius\Bundle\GridBundle\Builder\ActionGroup\ActionGroup`          | `Sylius\Component\Grid\Builder\ActionGroup\ActionGroup`          |
| `Sylius\Bundle\GridBundle\Builder\ActionGroup\ActionGroupInterface` | `Sylius\Component\Grid\Builder\ActionGroup\ActionGroupInterface` |
| `Sylius\Bundle\GridBundle\Builder\Field\FieldInterface`             | `Sylius\Component\Grid\Builder\Field\FieldInterface`             |
| `Sylius\Bundle\GridBundle\Builder\Filter\FilterInterface`           | `Sylius\Component\Grid\Builder\Filter\FilterInterface`           |
| `Sylius\Bundle\GridBundle\Builder\GridBuilder`                      | `Sylius\Component\Grid\Builder\GridBuilder`                      |
| `Sylius\Bundle\GridBundle\Builder\GridBuilderInterface`             | `Sylius\Component\Grid\Builder\GridBuilderInterface`             |

The previous classes & interfaces still be there for bc-layer purpose, but they are deprecated, please use the new ones instead.

#### PHP Grids

The `Sylius\Bundle\GridBundle\Grid\AbstractGrid` and the `Sylius\Bundle\GridBundle\Grid\GridInterface` are deprecated.
You should use the `Sylius\Component\Grid\Attribute\AsGrid` attribute only.

```diff
<?php

declare(strict_types=1);

namespace App\Grid;

use App\Entity\Book;
use Sylius\Bundle\GridBundle\Builder\GridBuilderInterface;
use Sylius\Bundle\GridBundle\Grid\AbstractGrid;
use Sylius\Bundle\GridBundle\Grid\ResourceAwareGridInterface;
use Sylius\Component\Grid\Attribute\AsGrid;

+#[AsGrid(resourceClass: Book::class, name: 'app_book')]
-final class BookGrid extends AbstractGrid implements ResourceAwareGridInterface
+final class BookGrid
{
-    public function buildGrid(GridBuilderInterface $gridBuilder): void
+    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
        // ...
    }
-    
-    public function getResourceClass(): string
-    {
-        return Book::class;
-    }
-
-    public static function getName(): string
-    {
-        return 'app_book'
-    }
}

```

#### YAML Grids

Using YAML to configure Grids is deprecated, please convert your Grids into PHP ones using
the [Grid converter](https://github.com/mamazu/grid-config-converter).

**Before**

```yaml
sylius_grid:
  grids:
    app_admin_book:
      driver:
        name: doctrine/orm
        options:
          class: App\Entity\Book
      fields:
        title:
          type: string
          label: app.ui.title
```

**After**

```php
<?php

namespace App\Grid;

use App\Entity\Book;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Component\Grid\Attribute\AsGrid;
use Sylius\Component\Grid\Builder\GridBuilderInterface;

#[AsGrid(
    name: 'app_admin_book',
    resourceClass: Book::class
)]
final class AdminBookGrid
{
    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
         $gridBuilder
            ->withFields(
                StringField::create('title')
                    ->setLabel('app.ui.title'),
            )
         ;
    }
}
```

The `Sylius\Component\Grid\Provider\ArrayGridProvider` is deprecated. This provider is responsible to convert a YAML
grid into a Grid definition.

#### PHP Grids within configuration files

Configuring Grids in Symfony configuration files is deprecated, please move your configuration files into PHP objects
using the `AsGrid` attribute.

**Before**

```php
<?php 

use App\Entity\Book;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Bundle\GridBundle\Config\GridConfig;
use Sylius\Component\Grid\Builder\GridBuilder;

return static function (GridConfig $grid) {
    $grid->addGrid(GridBuilder::create('app_admin_book', Book::class)
        ->withFields(
            StringField::create('title')
                ->setLabel('app.ui.title'),  
        )
    )
};
```

**after**

```php
<?php

namespace App\Grid;

use App\Entity\Book;
use Sylius\Bundle\GridBundle\Builder\Field\StringField;
use Sylius\Component\Grid\Attribute\AsGrid;
use Sylius\Component\Grid\Builder\GridBuilderInterface;

#[AsGrid(
    name: 'app_admin_book',
    resourceClass: Book::class
)]
final class AdminBookGrid
{
    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
         $gridBuilder
            ->withFields(
                StringField::create('title')
                    ->setLabel('app.ui.title'),
            )
         ;
    }
}
```

#### Grid events

Grid events are deprecated, please use Grid mutators instead.

**Before**

```php
namespace App\Grid;

use Sylius\Component\Grid\Event\GridDefinitionConverterEvent;
use Sylius\Component\Grid\Definition\Field;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: 'sylius.grid.admin_product', method: 'editFields')]
final class RemoveImageFromProductGridListener
{
    public function editFields(GridDefinitionConverterEvent $event): void
    {
        $grid = $event->getGrid();

        $grid->removeField('image');
    }
}
```

**After**

```php
<?php

namespace App\Grid\Mutator;

use Sylius\Component\Grid\Attribute\AsGridMutator;
use Sylius\Component\Grid\Builder\GridBuilderInterface;
use Sylius\Component\Grid\Mutator\GridMutatorInterface;

#[AsGridMutator(
    grid: 'sylius_admin_product', 
)]
class RemoveImageFromProductGridMutator implements GridMutatorInterface
{
    public function __invoke(GridBuilderInterface $gridBuilder): void
    {
        $gridBuilder->removeField('image');
    }
}
```

## UPGRADE FOR `1.15.x`

### FROM `1.14.x` TO `1.15.x`

#### General

1. The minimum version of Symfony 7 packages has been bumped from Symfony `^7.0` to `^7.2`
2. The minimum version of PHP has been bumped from PHP `^8.1` to `^8.2`

## UPGRADE FOR `1.11.x`

### FROM `1.10.x` TO `1.11.x`

#### Grid inheritance

The parent grid now should exist when using grid inheritance.

Example

```yaml
sylius_grid:
  grids:
    book:
      extends: product
```

Then the `product` grid should exist.
