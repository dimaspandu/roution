<?php

namespace Roution;

use function Roution\Strategies\create_regex_strategy;
use function Roution\Strategies\create_trie_strategy;

const DYNAMIC_ROUTE_THRESHOLD = 50;
const STRATEGY_AUTO = "auto";
const STRATEGY_REGEX = "regex";
const STRATEGY_TRIE = "trie";


class Options
{
    public bool $query;
    public string $strategy;
    public int $dynamic_threshold;

    public function __construct(bool $query = true, string $strategy = STRATEGY_AUTO, int $dynamic_threshold = DYNAMIC_ROUTE_THRESHOLD)
    {
        $this->query = $query;
        $this->strategy = $strategy;
        $this->dynamic_threshold = $dynamic_threshold;
    }
}

function default_options(): Options
{
    return new Options();
}

/**
 * Select the most appropriate matching strategy for a compiled collection.
 *
 * When strategy is "auto" (the default), the decision is automatic and based
 * on the number of dynamic routes. The explicit "regex" and "trie" values
 * bypass the automatic decision. The matching behavior remains identical
 * regardless of the chosen strategy.
 *
 * @return callable(string): array
 */
function select_strategy(CompiledRoutes $compiled, ?Options $options = null): callable
{
    if ($options === null) {
        $options = default_options();
    }

    $strategy = $options->strategy;
    if ($strategy === STRATEGY_TRIE) {
        return create_trie_strategy($compiled, $options->query);
    }
    if ($strategy === STRATEGY_REGEX) {
        return create_regex_strategy($compiled, $options->query);
    }
    if (count($compiled->dynamic_routes) >= $options->dynamic_threshold) {
        return create_trie_strategy($compiled, $options->query);
    }
    return create_regex_strategy($compiled, $options->query);
}
