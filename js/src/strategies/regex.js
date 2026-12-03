import { normalizePathname, splitSegments, parseQuery } from "../normalize.js";

/**
 * Build a regular expression for a single dynamic route.
 *
 * Each static segment becomes a literal (with regex-special characters
 * escaped); each ":name" segment becomes a capturing group. The pattern is
 * anchored with "^" and "$".
 *
 * @param {{route: string, segments: import("../pattern.js").PatternSegment[]}} route - The compiled dynamic route.
 * @returns {RegExp} The anchored regular expression.
 */
function buildRegex(route) {
  const pattern =
    "^/" +
    route.segments
      .map((segment) => {
        if (segment.type === "static") {
          return segment.value.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
        }
        return "([^/]+)";
      })
      .join("/") +
    "$";
  return new RegExp(pattern);
}

/**
 * Produce the path used for regex matching from a normalized pathname.
 *
 * The fast path returns the input unchanged when it already starts with "/"
 * and has no trailing slash, which is the common case and avoids allocating a
 * new array and string on every match. Edge cases (missing leading slash,
 * trailing or repeated slashes) fall back to splitting and rejoining so the
 * reconstructed path always matches the anchored patterns.
 *
 * @param {string} normalized - The normalized pathname.
 * @returns {string} The path to match against the compiled regular expressions.
 */
function toMatchPath(normalized) {
  if (normalized.charCodeAt(0) === 47 /* "/" */) {
    const last = normalized.length - 1;
    if (last === 0 || normalized.charCodeAt(last) !== 47 /* "/" */) {
      return normalized;
    }
  }
  return "/" + splitSegments(normalized).join("/");
}

/**
 * Create a matcher strategy backed by regular expressions.
 *
 * Suitable for collections with a moderate number of dynamic routes. Static
 * routes use an exact Map lookup, dynamic routes use precompiled regular
 * expressions, and an optional wildcard is used as a fallback.
 *
 * @param {import("../compile.js").CompiledRoutes} compiled - The compiled route collection.
 * @param {boolean} [includeQuery] - When true, parse the query string into the result.
 * @returns {import("../compile.js").MatchStrategy} A strategy exposing a match method.
 */
export function createRegexStrategy(compiled, includeQuery = true) {
  const regexRoutes = compiled.dynamicRoutes.map((route) => ({
    regex: buildRegex(route),
    paramNames: route.paramNames,
    route: route.route,
    value: route.value,
  }));

  return {
    match(pathname) {
      const normalized = normalizePathname(pathname);
      const query = includeQuery ? parseQuery(pathname) : {};

      const staticHit = compiled.staticRoutes.get(normalized);
      if (staticHit) {
        return {
          found: true,
          pathname: normalized,
          route: staticHit.route,
          params: {},
          query,
          value: staticHit.value,
        };
      }

      const path = toMatchPath(normalized);

      for (const entry of regexRoutes) {
        const match = entry.regex.exec(path);
        if (match) {
          const params = {};
          entry.paramNames.forEach((name, index) => {
            params[name] = decodeURIComponent(match[index + 1]);
          });
          return {
            found: true,
            pathname: normalized,
            route: entry.route,
            params,
            query,
            value: entry.value,
          };
        }
      }

      if (compiled.wildcard) {
        return {
          found: true,
          pathname: normalized,
          route: compiled.wildcard.route,
          params: {},
          query,
          value: compiled.wildcard.value,
        };
      }

      return {
        found: false,
        pathname: normalized,
        route: null,
        params: {},
        query,
        value: null,
      };
    },
  };
}
