<?php

namespace Roution\Strategies;

use function Roution\{make_result, normalize_pathname, parse_query, split_segments};

/**
 * Build a regular expression for a single dynamic route.
 *
 * Each static segment becomes a literal (with regex-special characters
 * escaped via preg_quote); each ":name" segment becomes a capturing group.
 * The pattern is anchored with "^" and "$" and uses "#" as the PCRE delimiter
 * to avoid clashing with the "/" path separator inside the pattern.
 */
function build_regex(\Roution\DynamicRoute $route): string
{
    $parts = [];
    foreach ($route->segments as $segment) {
        if ($segment->type === \Roution\SEGMENT_STATIC) {
            $parts[] = preg_quote($segment->value, "#");
        } else {
            $parts[] = "([^/]+)";
        }
    }
    return "#^/" . implode("/", $parts) . "$#";
}

/**
 * Produce the path used for regex matching from a normalized pathname.
 *
 * The fast path returns the input unchanged when it already starts with "/"
 * and has no trailing slash, which is the common case and avoids allocating a
 * new array and string on every match. Edge cases (missing leading slash,
 * trailing or repeated slashes) fall back to splitting and rejoining so the
 * reconstructed path always matches the anchored patterns.
 */
function to_match_path(string $normalized): string
{
    if ($normalized !== "" && $normalized[0] === "/") {
        $last = strlen($normalized) - 1;
        if ($last === 0 || $normalized[$last] !== "/") {
            return $normalized;
        }
    }
    return "/" . implode("/", split_segments($normalized));
}

/**
 * Create a matcher strategy backed by regular expressions.
 *
 * Suitable for collections with a moderate number of dynamic routes. Static
 * routes use an exact array lookup, dynamic routes use precompiled regular
 * expressions, and an optional wildcard is used as a fallback.
 *
 * @return callable(string): array
 */
function create_regex_strategy(\Roution\CompiledRoutes $compiled, bool $includeQuery = true): callable
{
    $regexRoutes = [];
    foreach ($compiled->dynamic_routes as $route) {
        $regexRoutes[] = [
            "regex" => build_regex($route),
            "param_names" => $route->param_names,
            "route" => $route->route,
            "value" => $route->value,
        ];
    }

    return function (string $pathname) use ($compiled, $includeQuery, $regexRoutes): array {
        $normalized = normalize_pathname($pathname);
        $query = $includeQuery ? parse_query($pathname) : [];

        if (isset($compiled->static_routes[$normalized])) {
            $staticHit = $compiled->static_routes[$normalized];
            return make_result(true, $normalized, $staticHit->route, [], $query, $staticHit->value);
        }

        $path = to_match_path($normalized);

        foreach ($regexRoutes as $entry) {
            if (preg_match($entry["regex"], $path, $matches) === 1) {
                $params = [];
                foreach ($entry["param_names"] as $index => $name) {
                    $params[$name] = rawurldecode($matches[$index + 1]);
                }
                return make_result(true, $normalized, $entry["route"], $params, $query, $entry["value"]);
            }
        }

        if ($compiled->wildcard !== null) {
            return make_result(true, $normalized, $compiled->wildcard->route, [], $query, $compiled->wildcard->value);
        }

        return make_result(false, $normalized, null, [], $query, null);
    };
}
