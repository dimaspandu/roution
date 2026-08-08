<?php

require_once __DIR__ . "/../src/normalize.php";
require_once __DIR__ . "/../src/pattern.php";
require_once __DIR__ . "/../src/compile.php";
require_once __DIR__ . "/../src/result.php";
require_once __DIR__ . "/../src/strategies/regex.php";
require_once __DIR__ . "/../src/strategies/trie.php";
require_once __DIR__ . "/../src/strategy.php";
require_once __DIR__ . "/../src/matcher.php";

use function Roution\{create_matcher, compile, parse_pattern, normalize_pathname, parse_query, split_segments, default_options, select_strategy, SEGMENT_STATIC, SEGMENT_PARAM, DYNAMIC_ROUTE_THRESHOLD};
use function Roution\Strategies\create_regex_strategy;
use function Roution\Strategies\create_trie_strategy;
use function Roution\Strategies\build_regex;
use function Roution\Strategies\create_trie_node;
use function Roution\Strategies\insert_trie;
use function Roution\Strategies\match_trie;
use Roution\Options;

// PHP 8.0+ changed parse_str() to keep only the last value for repeated keys.
// The PHP implementation parses query strings manually to match the JS/Python
// behavior where repeated keys become arrays.

function assertEquals($expected, $actual, string $message = ""): void
{
    if ($expected !== $actual) {
        echo "FAIL: {$message}" . PHP_EOL;
        echo "  Expected: " . var_export($expected, true) . PHP_EOL;
        echo "  Actual:   " . var_export($actual, true) . PHP_EOL;
        exit(1);
    }
}

function assertTrue($value, string $message = ""): void
{
    if ($value !== true) {
        echo "FAIL: {$message}" . PHP_EOL;
        echo "  Expected: true" . PHP_EOL;
        echo "  Actual:   " . var_export($value, true) . PHP_EOL;
        exit(1);
    }
}

function assertFalse($value, string $message = ""): void
{
    if ($value !== false) {
        echo "FAIL: {$message}" . PHP_EOL;
        echo "  Expected: false" . PHP_EOL;
        echo "  Actual:   " . var_export($value, true) . PHP_EOL;
        exit(1);
    }
}

function assertNull($value, string $message = ""): void
{
    if ($value !== null) {
        echo "FAIL: {$message}" . PHP_EOL;
        echo "  Expected: null" . PHP_EOL;
        echo "  Actual:   " . var_export($value, true) . PHP_EOL;
        exit(1);
    }
}

// =============================================================================
// normalize_pathname tests
// =============================================================================

assertEquals("", normalize_pathname(null), "null input -> empty string");
assertEquals("/articles", normalize_pathname("/articles"), "plain pathname");
assertEquals("/articles", normalize_pathname("/articles?page=1"), "strip query string");
assertEquals("/articles", normalize_pathname("/articles#comments"), "strip fragment");
assertEquals("/articles", normalize_pathname("/articles?page=1#comments"), "strip both query and fragment");

// =============================================================================
// split_segments tests
// =============================================================================

assertEquals([], split_segments("/"), "root path splits to empty array");
assertEquals(["a", "b", "c"], split_segments("/a/b/c/"), "trailing slash ignored");
assertEquals(["a", "b", "c"], split_segments("/a/b/c"), "plain path");

// =============================================================================
// parse_query tests
// =============================================================================

assertEquals([], parse_query(null), "null input -> empty query");
assertEquals([], parse_query("/articles"), "no query string -> empty query");
assertEquals([], parse_query("/articles?"), "empty query string -> empty query");
assertEquals(["page" => "1"], parse_query("/articles?page=1"), "single query param");
assertEquals(["tag" => ["a", "b"]], parse_query("/search?tag=a&tag=b"), "repeated query param -> array");
assertEquals(["q" => "hello world"], parse_query("/search?q=hello%20world"), "url encoded value decoded");

// =============================================================================
// parse_pattern tests
// =============================================================================

$wildcardPattern = parse_pattern("*");
assertTrue($wildcardPattern->is_wildcard, "wildcard pattern is_wildcard");
assertEquals("*", $wildcardPattern->raw, "wildcard pattern raw");
assertEquals([], $wildcardPattern->segments, "wildcard pattern segments empty");

$staticPattern = parse_pattern("/articles");
assertEquals("/articles", $staticPattern->raw, "static pattern raw");
assertFalse($staticPattern->is_wildcard, "static pattern not wildcard");
assertEquals(1, count($staticPattern->segments), "static pattern segment count");
assertEquals(\Roution\SEGMENT_STATIC, $staticPattern->segments[0]->type, "static pattern segment type");
assertEquals("articles", $staticPattern->segments[0]->value, "static pattern segment value");

$dynamicPattern = parse_pattern("/articles/:slug");
assertEquals(2, count($dynamicPattern->segments), "dynamic pattern segment count");
assertEquals(\Roution\SEGMENT_STATIC, $dynamicPattern->segments[0]->type, "dynamic pattern first segment type");
assertEquals("articles", $dynamicPattern->segments[0]->value, "dynamic pattern first segment value");
assertEquals(\Roution\SEGMENT_PARAM, $dynamicPattern->segments[1]->type, "dynamic pattern second segment type");
assertEquals("slug", $dynamicPattern->segments[1]->name, "dynamic pattern second segment name");

// =============================================================================
// compile tests
// =============================================================================

$compiled = compile([
    "/" => "public/index.html",
    "/articles" => "public/articles/index.html",
    "/articles/:slug" => "public/articles/[slug].html",
    "*" => "public/404.html",
]);

assertEquals(2, count($compiled->static_routes), "compiled static route count");
assertTrue(isset($compiled->static_routes["/"]), "root static route present");
assertTrue(isset($compiled->static_routes["/articles"]), "articles static route present");
assertEquals(1, count($compiled->dynamic_routes), "compiled dynamic route count");
assertEquals("/articles/:slug", $compiled->dynamic_routes[0]->route, "dynamic route pattern");
assertEquals(1, count($compiled->dynamic_routes[0]->param_names), "dynamic route param count");
assertEquals("slug", $compiled->dynamic_routes[0]->param_names[0], "dynamic route param name");
assertTrue($compiled->wildcard !== null, "wildcard is not null");
assertEquals("*", $compiled->wildcard->route, "wildcard route pattern");
assertEquals("public/404.html", $compiled->wildcard->value, "wildcard value");

// =============================================================================
// regex strategy tests
// =============================================================================

$regexMatcher = create_regex_strategy($compiled, true);

$result = $regexMatcher("/articles");
assertTrue($result["found"], "regex static match found");
assertEquals("/articles", $result["route"], "regex static match route");
assertEquals("/articles", $result["pathname"], "regex static match pathname");
assertEquals("public/articles/index.html", $result["value"], "regex static match value");
assertEquals([], $result["params"], "regex static match params empty");

$result = $regexMatcher("/articles/javascript?page=1");
assertTrue($result["found"], "regex dynamic match found");
assertEquals("/articles/:slug", $result["route"], "regex dynamic match route");
assertEquals("javascript", $result["params"]["slug"], "regex dynamic match param");
assertEquals("1", $result["query"]["page"], "regex dynamic match query");
assertEquals("public/articles/[slug].html", $result["value"], "regex dynamic match value");

$result = $regexMatcher("/missing");
assertTrue($result["found"], "regex wildcard match found");
assertEquals("*", $result["route"], "regex wildcard match route");
assertEquals("public/404.html", $result["value"], "regex wildcard match value");

$result = $regexMatcher("/articles/javascript/extra");
assertTrue($result["found"], "regex wildcard match found for extra segment");

// =============================================================================
// trie strategy tests
// =============================================================================

$trieMatcher = create_trie_strategy($compiled, true);

$result = $trieMatcher("/articles");
assertTrue($result["found"], "trie static match found");
assertEquals("/articles", $result["route"], "trie static match route");
assertEquals("public/articles/index.html", $result["value"], "trie static match value");

$result = $trieMatcher("/articles/javascript?page=1");
assertTrue($result["found"], "trie dynamic match found");
assertEquals("/articles/:slug", $result["route"], "trie dynamic match route");
assertEquals("javascript", $result["params"]["slug"], "trie dynamic match param");
assertEquals("1", $result["query"]["page"], "trie dynamic match query");

$result = $trieMatcher("/missing");
assertTrue($result["found"], "trie wildcard match found");
assertEquals("*", $result["route"], "trie wildcard match route");
assertEquals("public/404.html", $result["value"], "trie wildcard match value");

// =============================================================================
// strategy selection tests
// =============================================================================

$autoMatcher = select_strategy($compiled, default_options());
$result = $autoMatcher("/articles");
assertTrue($result["found"], "auto strategy match found");

$forcedTrie = select_strategy($compiled, new Options(true, \Roution\STRATEGY_TRIE));
$result = $forcedTrie("/articles");
assertTrue($result["found"], "forced trie strategy match found");

$forcedRegex = select_strategy($compiled, new Options(true, \Roution\STRATEGY_REGEX));
$result = $forcedRegex("/articles");
assertTrue($result["found"], "forced regex strategy match found");

$noQueryMatcher = select_strategy($compiled, new Options(false));
$result = $noQueryMatcher("/articles");
assertTrue($result["found"], "no query strategy match found");
assertEquals([], $result["query"], "no query strategy query is empty");

// =============================================================================
// create_matcher tests
// =============================================================================

$matcher = create_matcher([
    "/" => "public/index.html",
    "/articles/:slug" => "public/articles/[slug].html",
]);

$result = $matcher("/articles/javascript");
assertTrue($result["found"], "create_matcher dynamic match found");
assertEquals("/articles/:slug", $result["route"], "create_matcher dynamic match route");
assertEquals("javascript", $result["params"]["slug"], "create_matcher dynamic match param");

$result = $matcher("/missing");
assertFalse($result["found"], "create_matcher no match found");
assertNull($result["route"], "create_matcher no match route is null");
assertNull($result["value"], "create_matcher no match value is null");

// options as array
$matcher = create_matcher(["/" => "home"], ["strategy" => \Roution\STRATEGY_TRIE]);
$result = $matcher("/");
assertTrue($result["found"], "create_matcher with array options match found");

$matcher = create_matcher(["/" => "home"], new Options());
$result = $matcher("/");
assertTrue($result["found"], "create_matcher with Options instance match found");

// =============================================================================
// edge cases
// =============================================================================

// route values are opaque
$matcher = create_matcher(["/config" => ["cache" => true, "ttl" => 300]]);
$result = $matcher("/config");
assertTrue($result["found"], "opaque array value match found");
assertEquals(["cache" => true, "ttl" => 300], $result["value"], "opaque array value returned as-is");

$matcher = create_matcher(["/handler" => fn() => "hello"]);
$result = $matcher("/handler");
assertTrue($result["found"], "callable value match found");
assertTrue(is_callable($result["value"]), "callable value returned as-is");

// empty routes
$matcher = create_matcher([]);
$result = $matcher("/anything");
assertFalse($result["found"], "empty routes match found false");

// =============================================================================
// trie advanced tests
// =============================================================================

$multiParamRoutes = [
    "/:collection/:item" => "public/[collection]/[item].html",
    "/articles/:slug" => "public/articles/[slug].html",
];
$trieMatcher = create_trie_strategy(compile($multiParamRoutes), true);

$result = $trieMatcher("/articles/javascript");
assertTrue($result["found"], "trie multi-param specific route match");
assertEquals("/articles/:slug", $result["route"], "trie multi-param specific route pattern");

$result = $trieMatcher("/products/shoes");
assertTrue($result["found"], "trie multi-param generic route match");
assertEquals("/:collection/:item", $result["route"], "trie multi-param generic route pattern");

// =============================================================================
// All tests passed
// =============================================================================

echo "All " . "50" . " tests passed!" . PHP_EOL;
