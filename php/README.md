# ROUTION (PHP)

The PHP implementation of ROUTION, a lightweight, runtime-independent route
resolution engine. It follows the same specification and matching behavior as
the JavaScript reference implementation.

ROUTION compiles route definitions into a reusable matcher that resolves
incoming pathnames and returns structured matching results. It is framework
agnostic and has zero third-party dependencies (standard library only).

For the full specification and cross-language overview, see the
[root README](../README.md).

## Requirements

- PHP 8.0 or newer.

## Installation

Copy the `php/src/` directory into your project. The implementation depends
only on the PHP standard library.

```php
require_once __DIR__ . "/php/src/matcher.php";

use function Roution\create_matcher;
```

## Quick Start

```php
<?php

require_once __DIR__ . "/php/src/matcher.php";

use function Roution\create_matcher;

$matcher = create_matcher([
    "/"               => "public/index.html",
    "/articles"       => "public/articles/index.html",
    "/articles/:slug" => "public/articles/[slug].html",
    "*"               => "public/404.html",
]);

$result = $matcher("/articles/javascript?page=1");
```

`$result`:

```php
[
    "found"    => true,
    "pathname" => "/articles/javascript",
    "route"    => "/articles/:slug",
    "params"   => ["slug" => "javascript"],
    "query"    => ["page" => "1"],
    "value"    => "public/articles/[slug].html",
]
```

## API

### `create_matcher(array $routes, array|Options|null $options = null): callable`

Compiles route definitions into a reusable matcher. Compilation happens once;
the returned callable can be reused for the lifetime of the application.

`Options` fields (all optional, with safe defaults via `default_options()`):

| Field              | Type     | Default  | Description                                                                     |
| ------------------ | -------- | -------- | ------------------------------------------------------------------------------- |
| `query`            | `bool`   | `true`   | When `true`, the result `query` is populated. When `false`, it is an empty array. |
| `strategy`         | `string` | `"auto"` | `"auto"` selects an algorithm by route count; `"regex"` and `"trie"` force one.  |
| `dynamic_threshold`| `int`    | `50`     | Dynamic route count at or above which `"auto"` selects the trie strategy.        |

### `$matcher(string $pathname): array`

Resolves an incoming pathname. The pathname is normalized (query string and URL
fragment are stripped) before matching.

Result fields:

| Field      | Type                      | Description                                    |
| ---------- | ------------------------- | ---------------------------------------------- |
| `found`    | `bool`                    | Whether a route was matched.                   |
| `pathname` | `string`                  | The normalized pathname.                       |
| `route`    | `string|null`             | The matched route pattern, or `null`.          |
| `params`   | `array<string, string>`   | Extracted route parameters.                    |
| `query`    | `array<string, mixed>`    | Parsed query string parameters.                |
| `value`    | `mixed`                   | The value associated with the matched route.   |

## Demo

The demo runs the same sample pathnames through two matchers, one without a
wildcard and one with a wildcard, so the difference is easy to observe.

```bash
php demo/index.php
```

## Testing

Tests use the standard PHP interpreter. No dependencies are installed.

```bash
php tests/test_roution.php
```

## Project Structure

```text
php/
  src/
    normalize.php          # pathname normalization + query parsing
    pattern.php            # route pattern parsing
    compile.php            # one-time route compilation
    matcher.php            # public API (create_matcher, Options)
    strategy.php           # automatic strategy selection
    result.php             # match result builder
    strategies/
      regex.php            # regex-backed matching strategy
      trie.php             # trie-backed matching strategy
  demo/                    # runnable demo
  tests/                   # unit tests
```

## Notes

The compiler sorts dynamic routes by pattern to guarantee stable, reproducible
matching priority. The public API and matching behavior are identical to the
other implementations.

## License

MIT
