<?php

namespace Roution;

const SEGMENT_STATIC = "static";
const SEGMENT_PARAM = "param";


class Segment
{
    public string $type;
    public string $name = "";
    public string $value = "";

    public function __construct(string $type, string $name = "", string $value = "")
    {
        $this->type = $type;
        $this->name = $name;
        $this->value = $value;
    }
}


class ParsedPattern
{
    public string $raw;
    public bool $is_wildcard;
    public array $segments;

    public function __construct(string $raw, bool $is_wildcard, array $segments = [])
    {
        $this->raw = $raw;
        $this->is_wildcard = $is_wildcard;
        $this->segments = $segments;
    }
}

/**
 * Parse a route pattern into structured segments.
 *
 * The wildcard pattern "*" is recognized as a standalone fallback route.
 * Static segments become Segment(type="static", value=...) and ":name"
 * segments become Segment(type="param", name=...).
 */
function parse_pattern(string $pattern): ParsedPattern
{
    if ($pattern === "*") {
        return new ParsedPattern($pattern, true, []);
    }

    $segments = [];
    foreach (explode("/", $pattern) as $part) {
        if ($part === "") {
            continue;
        }
        if (str_starts_with($part, ":")) {
            $segments[] = new Segment(SEGMENT_PARAM, substr($part, 1));
        } else {
            $segments[] = new Segment(SEGMENT_STATIC, "", $part);
        }
    }
    return new ParsedPattern($pattern, false, $segments);
}
