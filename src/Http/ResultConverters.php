<?php

declare(strict_types=1);

namespace Kalyx\Core\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * The registered result converters. Packages add theirs in their service provider.
 */
final class ResultConverters
{
    /** @var list<ResultConverter> */
    private array $converters = [];

    public function add(ResultConverter $converter): void
    {
        $this->converters[] = $converter;
    }

    public function convert(mixed $result, ServerRequestInterface $request, string $origin): ResponseInterface
    {
        if ($result instanceof ResponseInterface) {
            return $result;
        }

        foreach ($this->converters as $converter) {
            if ($converter->supports($result)) {
                return $converter->convert($result, $request);
            }
        }

        throw new \UnexpectedValueException(sprintf(
            '%s returned %s. A handler must return a response, or something a registered ResultConverter supports.',
            $origin,
            get_debug_type($result),
        ));
    }

    /**
     * @return list<ResultConverter>
     */
    public function all(): array
    {
        return $this->converters;
    }
}
