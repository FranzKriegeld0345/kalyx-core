<?php

declare(strict_types=1);

namespace Kalyx\Core\Http\Routing;

/**
 * A compiled route path. `/vod/{id:\d+}` becomes a regex with a named group per parameter.
 */
final readonly class RoutePattern
{
    private const string PARAMETER = '~\{([A-Za-z_][A-Za-z0-9_]*)(?::((?:[^{}]++|\{[^{}]*\})+))?\}~';

    /**
     * @param array<string, string> $parameters Parameter name => its own regex.
     */
    private function __construct(
        public string $path,
        public string $regex,
        public array $parameters,
    ) {
    }

    public static function compile(string $path): self
    {
        $path = '/' . trim($path, '/');
        $parameters = [];
        $regex = '';
        $offset = 0;

        preg_match_all(self::PARAMETER, $path, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($matches as $match) {
            [$whole, $start] = $match[0];
            $name = $match[1][0];
            $pattern = isset($match[2]) && $match[2][1] !== -1 ? $match[2][0] : '[^/]+';

            if (isset($parameters[$name])) {
                throw new \InvalidArgumentException(sprintf('Route "%s" uses the parameter {%s} twice.', $path, $name));
            }

            if (@preg_match('~^' . $pattern . '$~', '') === false) {
                throw new \InvalidArgumentException(sprintf('Route "%s": invalid pattern for {%s}.', $path, $name));
            }

            $regex .= preg_quote(substr($path, $offset, $start - $offset), '~');
            $regex .= '(?P<' . $name . '>' . $pattern . ')';
            $parameters[$name] = $pattern;
            $offset = $start + strlen($whole);
        }

        $regex .= preg_quote(substr($path, $offset), '~');

        return new self($path, '~^' . $regex . '$~', $parameters);
    }

    /**
     * @return array<string, string>|null The parameters, or null when the path does not match.
     */
    public function match(string $path): ?array
    {
        if (!preg_match($this->regex, $path, $matches)) {
            return null;
        }

        $values = [];

        foreach (array_keys($this->parameters) as $name) {
            $values[$name] = rawurldecode($matches[$name]);
        }

        return $values;
    }

    /**
     * Build a concrete path. Values that are not path parameters are returned in `$rest`.
     *
     * @param array<string, scalar> $values
     * @param array<string, scalar> $rest
     * @param-out array<string, scalar> $rest
     */
    public function build(array $values, ?array &$rest = null): string
    {
        $rest = $values;

        $path = preg_replace_callback(self::PARAMETER, function (array $match) use ($values, &$rest): string {
            $name = $match[1];

            if (!array_key_exists($name, $values)) {
                throw new \InvalidArgumentException(sprintf('Missing value for {%s} in "%s".', $name, $this->path));
            }

            $value = (string) $values[$name];
            $encoded = rawurlencode($value);

            // Checked in encoded form, the same form match() sees in a request path.
            if (!preg_match('~^' . $this->parameters[$name] . '$~', $encoded)) {
                throw new \InvalidArgumentException(sprintf(
                    'Value "%s" for {%s} does not match %s in "%s".',
                    $value,
                    $name,
                    $this->parameters[$name],
                    $this->path,
                ));
            }

            unset($rest[$name]);

            return $encoded;
        }, $this->path);

        return (string) $path;
    }
}
