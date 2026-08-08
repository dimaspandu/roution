<?php

namespace Roution;

use function Roution\compile;
use function Roution\select_strategy;

/**
 * Create a reusable matcher from route definitions.
 *
 * Route definitions are compiled once. The matching strategy (regex or trie)
 * is selected automatically based on the compiled collection unless overridden
 * through options. The public API and matching behavior stay the same either
 * way.
 *
 * @param array<string, mixed> $routes
 * @param array<string, mixed>|Options|null $options
 * @return callable(string): array
 * @throws \InvalidArgumentException If routes is not a non-null array.
 */
function create_matcher(array $routes, $options = null): callable
{
    if ($options instanceof Options) {
        $resolved = $options;
    } elseif (is_array($options)) {
        $resolved = new Options(
            (bool) ($options["query"] ?? true),
            (string) ($options["strategy"] ?? STRATEGY_AUTO),
            (int) ($options["dynamic_threshold"] ?? DYNAMIC_ROUTE_THRESHOLD)
        );
    } else {
        $resolved = new Options();
    }

    $compiled = compile($routes);
    return select_strategy($compiled, $resolved);
}
