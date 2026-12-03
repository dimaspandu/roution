# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.1.0] - 2026-12-03

### Removed

- Go, Dart, and Rust implementations and their folders (`go/`, `dart/`,
  `rust/`). Go is covered by the standard library `ServeMux`; Dart and Rust had
  no current need. The reference JavaScript implementation and the Python and
  PHP ports remain.

### Changed

- Lowered `DYNAMIC_ROUTE_THRESHOLD` from `50` to `20` across the JavaScript,
  Python, and PHP implementations. Collections with 20 or more dynamic routes
  now select the trie strategy under `"auto"`, avoiding the regex strategy's
  linear scan and keeping dynamic-route matching flat as the route count grows.
- Added a fast path in the regex strategy (`to_match_path` / `_to_match_path`)
  that reuses the normalized pathname when it already has a leading slash and no
  trailing slash, removing per-match array and string allocations. Edge cases
  (missing leading slash, trailing or repeated slashes) still fall back to
  splitting and rejoining, so matching behavior is unchanged.

## [1.0.5] - 2026-08-08

### Added

- Per-language README for PHP (`php/README.md`) documenting requirements,
  installation, quick start, API, demo, testing, and project structure,
  matching the existing Go and Python READMEs.

## [1.0.4] - 2026-08-08

### Added

- First stable PHP implementation under `php/`, matching the JavaScript engine:
  - Public API `create_matcher(routes, options)` returning a callable matcher
    with `match(pathname)` returning an associative array with `found`,
    `pathname`, `route`, `params`, `query`, and `value`.
  - Options: `query` (bool, default `true`), `strategy` (`auto`/`regex`/`trie`,
    default `auto`), `dynamic_threshold` (int, default `50`).
  - Compile/regex/trie strategy layers plus `normalize`, `pattern`, and
    automatic strategy selection.
  - Zero third-party dependencies (standard library only); runtime requires
    PHP 8.0 or newer.
  - Runnable demo under `php/demo/` and unit tests via `php tests/test_roution.php`.
- Updated root `README.md` to mark PHP as Stable and document installation,
  quick start, demo, and testing instructions.

## [1.0.3] - 2026-07-15

### Added

- First stable Go implementation under `go/`, matching the JavaScript engine:
  - Public API `CreateMatcher(routes, ...Options)` returning a matcher with
    `Match(pathname)` (`matchResult` with `Found`, `Pathname`, `Route`,
    `Params`, `Query`, `Value`).
  - Options: `Query` (bool, default `true`), `Strategy` (`auto`/`regex`/`trie`,
    default `auto`), `DynamicThreshold` (int, default `50`).
  - Compile/regex/trie strategy layers plus `normalize`, `pattern`, and
    automatic strategy selection (`DynamicThreshold`).
  - Zero third-party dependencies (standard library only); module path
    `github.com/dimaspandu/roution`.
  - Runnable demo under `go/demo/` and unit tests via `go test ./...`.
- First stable Python implementation under `python/`, matching the JavaScript
  engine:
  - Public API `create_matcher(routes, options)` returning a matcher with
    `match(pathname)` (`MatchResult` dataclass with `found`, `pathname`,
    `route`, `params`, `query`, `value`).
  - Options: `query` (bool, default `True`), `strategy` (`auto`/`regex`/`trie`,
    default `auto`), `dynamic_threshold` (int, default `50`).
  - Compile/regex/trie strategy layers plus `normalize`, `pattern`, and
    automatic strategy selection (`DYNAMIC_ROUTE_THRESHOLD`).
  - Zero third-party dependencies (standard library only); package `roution`.
  - Runnable demo under `python/examples/basic/` and unit tests via
    `python -m unittest discover -s tests`.
- Per-language READMEs (`go/README.md`, `python/README.md`) documenting
  installation, quick start, API, demo, and testing in English.
- `.gitignore` files for `go/` (build artifacts) and `python/` (bytecode,
  virtual environments, build outputs).
- Language placeholders (Dart, PHP, Rust) scaffolded with a "waiting for the
  next sprint" note; not implemented yet.
- Updated root `README.md` language table and `CHANGELOG.md` to reflect the
  multi-language status.

## [1.0.2] - 2026-07-10

### Added

- Optional `options` argument for `createMatcher(routes, options)`:
  - `query` (boolean, default `true`): when `false`, the `query` field in the
    matching result is always an empty object.
  - `strategy` (`"auto"` | `"regex"` | `"trie"`, default `"auto"`): overrides
    the automatic strategy selection with an explicit matching algorithm.
  - `dynamicThreshold` (number, default `50`): dynamic route count at or above
    which the `"auto"` strategy selects the trie strategy.
- All options are optional and keep the previous default behavior, so existing
  usage is unchanged.

## [1.0.1] - 2026-07-10

### Added

- `query` field in the matching result. The query string is now parsed and
  exposed as `query` using standard HTTP semantics: values are strings, repeated
  keys become arrays, URL encoding is decoded, and the URL fragment is ignored.
  When there is no query string, `query` is an empty object.

## [1.0.0] - 2026-07-10

### Added

- Initial release of ROUTION, a lightweight, runtime-independent route
  resolution engine for JavaScript.
- Public API: `createMatcher(routes)` returning a matcher with a `match(pathname)`
  method.
- Static route matching (exact pathname lookup).
- Dynamic route parameters using the `:name` syntax (e.g. `/articles/:slug`).
- Wildcard fallback route (`*`) for unmatched pathnames.
- Automatic pathname normalization that strips query strings and URL fragments
  before matching.
- Structured matching result containing `found`, `pathname`, `route`, `params`,
  and `value`.
- Opaque route values: any JavaScript value (string, object, array, function,
  etc.) is returned as-is and never executed or interpreted by the engine.
- Layered, unit-testable architecture:
  - `src/normalize.js` - pathname normalization and segment splitting.
  - `src/pattern.js` - route pattern parsing.
  - `src/compile.js` - one-time compilation into a reusable route collection.
  - `src/strategy.js` - automatic strategy selection.
  - `src/strategies/regex.js` - regex-backed matching strategy.
  - `src/strategies/trie.js` - trie-backed matching strategy for large route sets.
  - `src/roution.js` - public API entry point.
- Automatic matching strategy selection based on the number of dynamic routes,
  switching from the regex strategy to the trie strategy at a configurable
  threshold (`DYNAMIC_ROUTE_THRESHOLD`).
- Full unit test suite under `tests/` using the built-in Node.js test runner
  (zero runtime dependencies, no `npm install` required).
- Runnable demo under `demo/` showcasing various route value types and match
  results, including wildcard fallback.
- `package.json` scripts: `npm test` and `npm run demo`.
- MIT license.
