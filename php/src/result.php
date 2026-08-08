<?php

namespace Roution;

/**
 * Build a structured matching result (mirrors the JavaScript shape).
 *
 * @return array{found: bool, pathname: string, route: string|null, params: array<string, string>, query: array<string, mixed>, value: mixed}
 */
function make_result(bool $found, string $pathname, ?string $route, array $params, array $query, $value): array
{
    return [
        "found" => $found,
        "pathname" => $pathname,
        "route" => $route,
        "params" => $params,
        "query" => $query,
        "value" => $value,
    ];
}
