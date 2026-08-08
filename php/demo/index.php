<?php

require_once __DIR__ . "/../src/normalize.php";
require_once __DIR__ . "/../src/pattern.php";
require_once __DIR__ . "/../src/compile.php";
require_once __DIR__ . "/../src/result.php";
require_once __DIR__ . "/../src/strategies/regex.php";
require_once __DIR__ . "/../src/strategies/trie.php";
require_once __DIR__ . "/../src/strategy.php";
require_once __DIR__ . "/../src/matcher.php";

use function Roution\create_matcher;

$baseRoutes = [
    "/" => "public/index.html",
    "/about" => "public/about.html",
    "/articles" => "public/articles/index.html",
    "/articles/:slug" => "public/articles/[slug].html",
    "/contact" => "public/contact.html",
    "/version" => "1.0.0",
    "/numbers" => [1, 2, 3],
    "/health" => fn() => ["status" => "ok"],
    "/time" => fn() => gmdate("c"),
];

$samples = [
    "/",
    "/about",
    "/articles",
    "/articles/javascript",
    "/articles/javascript?page=1",
    "/articles/javascript/extra",
    "/version",
    "/numbers",
    "/health",
    "/time",
    "/contact",
    "/missing/page",
    "/wild/card/path",
    "/not-a-real-page",
];

function format_value($value): string
{
    if ($value === null) {
        return "null";
    }
    if (is_callable($value)) {
        return "[Function]";
    }
    if (is_array($value)) {
        return json_encode($value);
    }
    return (string) $value;
}

function format_route(?string $route): string
{
    return $route ?? "null";
}

function to_json($value): string
{
    return json_encode($value);
}

function run_scenario(string $title, array $routes): void
{
    $matcher = create_matcher($routes);

    echo str_repeat("=", 70) . PHP_EOL;
    echo $title . PHP_EOL;
    echo str_repeat("=", 70) . PHP_EOL;
    echo "Route collection:" . PHP_EOL;
    echo json_encode(array_keys($routes), JSON_PRETTY_PRINT) . PHP_EOL;
    echo PHP_EOL;
    echo "Match samples:" . PHP_EOL;
    echo PHP_EOL;

    global $samples;
    foreach ($samples as $pathname) {
        $result = $matcher($pathname);
        echo "pathname: {$pathname}" . PHP_EOL;
        echo "  found:    " . to_json($result["found"]) . PHP_EOL;
        echo "  route:    " . format_route($result["route"]) . PHP_EOL;
        echo "  pathname: " . $result["pathname"] . PHP_EOL;
        echo "  params:   " . to_json($result["params"]) . PHP_EOL;
        echo "  query:    " . to_json($result["query"]) . PHP_EOL;
        echo "  value:    " . format_value($result["value"]) . PHP_EOL;
        echo PHP_EOL;
    }
}

run_scenario('WITHOUT wildcard (unmatched -> found: false)', $baseRoutes);

$withWildcard = $baseRoutes;
$withWildcard["*"] = "public/404.html";
run_scenario('WITH wildcard "*" (unmatched -> found: true, value: public/404.html)', $withWildcard);
