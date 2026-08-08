<?php

namespace Roution;

use function Roution\parse_pattern;

class StaticRoute
{
    public string $route;
    public $value;

    public function __construct(string $route, $value)
    {
        $this->route = $route;
        $this->value = $value;
    }
}

class DynamicRoute
{
    public string $route;
    public $value;
    /** @var Segment[] */
    public array $segments;
    /** @var string[] */
    public array $param_names;

    public function __construct(string $route, $value, array $segments, array $param_names)
    {
        $this->route = $route;
        $this->value = $value;
        $this->segments = $segments;
        $this->param_names = $param_names;
    }
}

class CompiledRoutes
{
    /** @var array<string, StaticRoute> */
    public array $static_routes;
    /** @var DynamicRoute[] */
    public array $dynamic_routes;
    public ?StaticRoute $wildcard;

    public function __construct(array $static_routes = [], array $dynamic_routes = [], ?StaticRoute $wildcard = null)
    {
        $this->static_routes = $static_routes;
        $this->dynamic_routes = $dynamic_routes;
        $this->wildcard = $wildcard;
    }
}

/**
 * Compile route definitions into an internal, reusable representation.
 *
 * Routes are partitioned into static routes (exact lookup), dynamic routes
 * (segments containing parameters), and an optional wildcard fallback.
 * Compilation happens once; the result is reused for every match.
 *
 * @param array<string, mixed> $routes
 * @return CompiledRoutes
 */
function compile(array $routes): CompiledRoutes
{
    $staticRoutes = [];
    $dynamicRoutes = [];
    $wildcard = null;

    foreach ($routes as $pattern => $value) {
        $parsed = parse_pattern($pattern);

        if ($parsed->is_wildcard) {
            $wildcard = new StaticRoute($pattern, $value);
            continue;
        }

        $onlyStatic = true;
        foreach ($parsed->segments as $segment) {
            if ($segment->type !== SEGMENT_STATIC) {
                $onlyStatic = false;
                break;
            }
        }

        if ($onlyStatic) {
            $staticRoutes[$parsed->raw] = new StaticRoute($pattern, $value);
            continue;
        }

        $paramNames = [];
        foreach ($parsed->segments as $segment) {
            if ($segment->type === SEGMENT_PARAM) {
                $paramNames[] = $segment->name;
            }
        }

        $dynamicRoutes[] = new DynamicRoute(
            $pattern,
            $value,
            $parsed->segments,
            $paramNames
        );
    }

    usort($dynamicRoutes, function (DynamicRoute $a, DynamicRoute $b): int {
        return $a->route <=> $b->route;
    });

    return new CompiledRoutes($staticRoutes, $dynamicRoutes, $wildcard);
}
