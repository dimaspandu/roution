<?php

namespace Roution\Strategies;

use function Roution\{make_result, normalize_pathname, parse_query, split_segments};

/**
 * Create an empty trie node.
 *
 * @return array{static_children: array<string, array>, param_child: array|null, terminal: array|null, wildcard: array|null}
 */
function create_trie_node(): array
{
    return [
        "static_children" => [],
        "param_child" => null,
        "terminal" => null,
        "wildcard" => null,
    ];
}

/**
 * Insert a route entry into the trie.
 */
function insert_trie(array &$root, array $segments, array $entry): void
{
    $node = &$root;
    foreach ($segments as $segment) {
        if ($segment->type === \Roution\SEGMENT_PARAM) {
            if ($node["param_child"] === null) {
                $node["param_child"] = [
                    "name" => $segment->name,
                    "node" => create_trie_node(),
                ];
            }
            $node = &$node["param_child"]["node"];
            continue;
        }
        if (!isset($node["static_children"][$segment->value])) {
            $node["static_children"][$segment->value] = create_trie_node();
        }
        $node = &$node["static_children"][$segment->value];
    }
    $node["terminal"] = $entry;
}

/**
 * Build a path trie from a compiled route collection.
 */
function build_trie(\Roution\CompiledRoutes $compiled): array
{
    $root = create_trie_node();
    if ($compiled->wildcard !== null) {
        $root["wildcard"] = [
            "route" => $compiled->wildcard->route,
            "value" => $compiled->wildcard->value,
        ];
    }

    foreach ($compiled->static_routes as $raw => $entry) {
        $parsed = \Roution\parse_pattern($raw);
        insert_trie($root, $parsed->segments, [
            "route" => $entry->route,
            "value" => $entry->value,
        ]);
    }
    foreach ($compiled->dynamic_routes as $route) {
        insert_trie($root, $route->segments, [
            "route" => $route->route,
            "value" => $route->value,
        ]);
    }

    return $root;
}

/**
 * Walk the trie for a list of segments and return the first match.
 */
function match_trie(array $root, array $segments): ?array
{
    $node = $root;
    $params = [];

    foreach ($segments as $segment) {
        if (isset($node["static_children"][$segment])) {
            $node = $node["static_children"][$segment];
            continue;
        }
        if ($node["param_child"] !== null) {
            $params[$node["param_child"]["name"]] = rawurldecode($segment);
            $node = $node["param_child"]["node"];
            continue;
        }
        return null;
    }

    if ($node["terminal"] !== null) {
        return ["terminal" => $node["terminal"], "params" => $params];
    }
    return null;
}

/**
 * Create a matcher strategy backed by a path trie.
 *
 * Suitable for collections with a large number of routes. Static and
 * dynamic routes live in the same trie; an optional wildcard is the fallback.
 *
 * @return callable(string): array
 */
function create_trie_strategy(\Roution\CompiledRoutes $compiled, bool $includeQuery = true): callable
{
    $root = build_trie($compiled);

    return function (string $pathname) use ($root, $includeQuery): array {
        $normalized = normalize_pathname($pathname);
        $query = $includeQuery ? parse_query($pathname) : [];
        $segments = split_segments($normalized);

        $matched = match_trie($root, $segments);
        if ($matched !== null) {
            return make_result(true, $normalized, $matched["terminal"]["route"], $matched["params"], $query, $matched["terminal"]["value"]);
        }

        if ($root["wildcard"] !== null) {
            return make_result(true, $normalized, $root["wildcard"]["route"], [], $query, $root["wildcard"]["value"]);
        }

        return make_result(false, $normalized, null, [], $query, null);
    };
}
