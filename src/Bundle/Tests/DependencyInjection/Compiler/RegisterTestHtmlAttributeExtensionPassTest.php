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

namespace Sylius\Bundle\GridBundle\Tests\DependencyInjection\Compiler;

use Matthias\SymfonyDependencyInjectionTest\PhpUnit\AbstractCompilerPassTestCase;
use Sylius\Bundle\GridBundle\DependencyInjection\Compiler\RegisterTestHtmlAttributeExtensionPass;
use Sylius\Component\Grid\Twig\StubTestHtmlAttributeExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Twig\Environment;

final class RegisterTestHtmlAttributeExtensionPassTest extends AbstractCompilerPassTestCase
{
    public function testItRegistersTheTestHtmlAttributeExtension(): void
    {
        $this->setDefinition('twig', new Definition(Environment::class));

        $this->compile();

        $this->assertContainerBuilderHasService(RegisterTestHtmlAttributeExtensionPass::SERVICE_ID, StubTestHtmlAttributeExtension::class);
        $this->assertContainerBuilderHasServiceDefinitionWithTag(RegisterTestHtmlAttributeExtensionPass::SERVICE_ID, 'twig.extension');
    }

    public function testItDoesNotRegisterTheExtensionWithoutTwig(): void
    {
        $this->compile();

        $this->assertContainerBuilderNotHasService(RegisterTestHtmlAttributeExtensionPass::SERVICE_ID);
    }

    public function testItDoesNotRegisterTheExtensionWhenTwigExtraRegistersIt(): void
    {
        $this->setDefinition('twig', new Definition(Environment::class));
        $this->setDefinition('sylius_twig_extra.twig.extension.test_html_attribute', new Definition());

        $this->compile();

        $this->assertContainerBuilderNotHasService(RegisterTestHtmlAttributeExtensionPass::SERVICE_ID);
    }

    public function testItDoesNotRegisterTheExtensionWhenTwigExtraExtensionIsRegisteredUnderAnotherId(): void
    {
        $this->setDefinition('twig', new Definition(Environment::class));
        $this->setDefinition(
            'app.twig.extension.test_html_attribute',
            (new Definition('Sylius\TwigExtra\Twig\Extension\TestHtmlAttributeExtension'))->addTag('twig.extension'),
        );

        $this->compile();

        $this->assertContainerBuilderNotHasService(RegisterTestHtmlAttributeExtensionPass::SERVICE_ID);
    }

    protected function registerCompilerPass(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new RegisterTestHtmlAttributeExtensionPass());
    }
}
