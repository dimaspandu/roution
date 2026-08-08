<?php

namespace Roution;

/**
 * Strip the URL fragment and query string from an incoming pathname.
 *
 * Everything after the first "#" or "?" is discarded. No other transformation
 * is applied, so the result remains a raw pathname.
 */
function normalize_pathname($input): string
{
    if ($input === null) {
        return "";
    }
    $path = (string) $input;

    $hashIndex = strpos($path, "#");
    if ($hashIndex !== false) {
        $path = substr($path, 0, $hashIndex);
    }

    $queryIndex = strpos($path, "?");
    if ($queryIndex !== false) {
        $path = substr($path, 0, $queryIndex);
    }

    return $path;
}

/**
 * Split a pathname into its non-empty segments.
 *
 * Leading and trailing slashes are ignored, so "/a/b/c/" yields ["a", "b", "c"]
 * and "/" yields [].
 */
function split_segments(string $pathname): array
{
    return array_values(array_filter(explode("/", $pathname), fn($s) => $s !== ""));
}

/**
 * Parse the query string of an incoming pathname into an associative array.
 *
 * Values follow standard HTTP semantics: single values are strings and
 * repeated keys are collected into an array. URL encoding is decoded
 * automatically and the URL fragment is ignored. Returns [] when there is
 * no query string.
 */
function parse_query($input): array
{
    if ($input === null) {
        return [];
    }
    $path = (string) $input;

    $hashIndex = strpos($path, "#");
    if ($hashIndex !== false) {
        $path = substr($path, 0, $hashIndex);
    }

    $queryIndex = strpos($path, "?");
    if ($queryIndex === false) {
        return [];
    }

    $query = substr($path, $queryIndex + 1);
    if ($query === "") {
        return [];
    }

    $result = [];
    foreach (explode("&", $query) as $pair) {
        if ($pair === "") {
            continue;
        }
        $kv = explode("=", $pair, 2);
        $key = urldecode($kv[0]);
        $value = isset($kv[1]) ? urldecode($kv[1]) : "";

        if (array_key_exists($key, $result)) {
            $existing = $result[$key];
            if (is_array($existing)) {
                $existing[] = $value;
            } else {
                $result[$key] = [$existing, $value];
            }
        } else {
            $result[$key] = $value;
        }
    }

    return $result;
}
