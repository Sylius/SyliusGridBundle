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

namespace Sylius\Grid\Symfony\DependencyInjection\Compiler;

use Sylius\Grid\Twig\StubTestHtmlAttributeExtension;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Registers the "sylius_test_html_attribute" Twig function used by the grid themes, unless sylius/twig-extra does.
 * Twig keeps the last function registered with a name, so both must never be registered.
 */
final class RegisterTestHtmlAttributeExtensionPass implements CompilerPassInterface
{
    public const SERVICE_ID = 'sylius_grid.twig.extension.test_html_attribute';

    private const TWIG_EXTRA_SERVICE_ID = 'sylius_twig_extra.twig.extension.test_html_attribute';

    private const TWIG_EXTRA_CLASS = 'Sylius\TwigExtra\Twig\Extension\TestHtmlAttributeExtension';

    public function process(ContainerBuilder $container): void
    {
        if (!$container->has('twig') || $this->isRegisteredByTwigExtra($container)) {
            return;
        }

        $container->setDefinition(
            self::SERVICE_ID,
            (new Definition(StubTestHtmlAttributeExtension::class))
                ->addTag('twig.extension'),
        );
    }

    private function isRegisteredByTwigExtra(ContainerBuilder $container): bool
    {
        if ($container->has(self::TWIG_EXTRA_SERVICE_ID)) {
            return true;
        }

        foreach (array_keys($container->findTaggedServiceIds('twig.extension')) as $id) {
            if (self::TWIG_EXTRA_CLASS === $container->getDefinition($id)->getClass()) {
                return true;
            }
        }

        return false;
    }
}

if (!class_exists(\Sylius\Bundle\GridBundle\DependencyInjection\Compiler\RegisterTestHtmlAttributeExtensionPass::class, false)) {
    class_alias(RegisterTestHtmlAttributeExtensionPass::class, \Sylius\Bundle\GridBundle\DependencyInjection\Compiler\RegisterTestHtmlAttributeExtensionPass::class);
}
