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

namespace Sylius\Grid\Configuration;

use Webmozart\Assert\Assert;

final class GridConfigurationSortingHandler implements GridConfigurationSortingHandlerInterface
{
    /**
     * @param array{
     *        fields?: array<string, array{sortable?: bool}>,
     *        sorting?: array<string, string>,
     * } $gridConfiguration
     */
    public function handle(array $gridConfiguration): array
    {
        if (false === isset($gridConfiguration['sorting'])) {
            return $gridConfiguration;
        }

        foreach ($gridConfiguration['sorting'] as $sorting => $order) {
            /** @var array<string, mixed> $fields */
            $fields = $gridConfiguration['fields'] ?? [];
            Assert::keyExists(
                $fields,
                $sorting,
                sprintf('Missing configuration for field "%s". You can not sort by fields that are not configured.', $sorting),
            );

            if (isset($gridConfiguration['fields'][$sorting]['sortable'])) {
                continue;
            }

            $gridConfiguration['fields'][$sorting]['sortable'] = true;
        }

        return $gridConfiguration;
    }
}

if (!class_exists(\Sylius\Component\Grid\Configuration\GridConfigurationSortingHandler::class, false)) {
    class_alias(GridConfigurationSortingHandler::class, \Sylius\Component\Grid\Configuration\GridConfigurationSortingHandler::class);
}
