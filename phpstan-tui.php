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

use Symfony\Component\Tui\Tui;
use Symfony\UX\Autocomplete\AutocompleterRegistry;

// symfony/tui (which needs Symfony 8.1) and symfony/ux-autocomplete are optional: without them, the classes built
// on them are not analysed. PHPStan caches its container by the content of this file, not by its result: a cache
// directory for each case keeps a run without a package from excluding these classes in the next run with it.
$hasTui = class_exists(Tui::class);
$hasAutocomplete = class_exists(AutocompleterRegistry::class);
$tmpDir = sys_get_temp_dir() . '/phpstan-sylius-grid' . ($hasTui ? '-tui' : '') . ($hasAutocomplete ? '-autocomplete' : '');
$excludes = [];

if (!$hasTui) {
    array_push(
        $excludes,
        __DIR__ . '/src/Bundle/Command/GridTuiCommand.php',
        __DIR__ . '/src/Component/Tui/Draw.php',
        __DIR__ . '/src/Component/Tui/Event/*',
        __DIR__ . '/src/Component/Tui/GridBrowser.php',
        __DIR__ . '/src/Component/Tui/GridBrowserInterface.php',
        __DIR__ . '/src/Component/Tui/Screen.php',
        __DIR__ . '/src/Component/Tui/Widget/*',
    );
}

if (!$hasAutocomplete) {
    $excludes[] = __DIR__ . '/src/Component/Tui/AutocompleteSearch.php';
}

return [
    'parameters' => [
        'tmpDir' => $tmpDir,
    ] + ([] === $excludes ? [] : ['excludePaths' => ['analyseAndScan' => $excludes]]),
];
