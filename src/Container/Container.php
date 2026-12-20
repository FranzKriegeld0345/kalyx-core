<?php

declare(strict_types=1);

namespace Kalyx\Core\Container;

use Kalyx\Core\Support\Source;
use Psr\Container\ContainerInterface;

/**
 * PSR-11 container with constructor autowiring.
 *
 * Classes are built from their constructor types. Interfaces and scalars need an explicit
 * binding. Every service is shared (built once) unless it was bound with `shared: false`.
 * There is no global accessor: code asks for what it needs in its constructor.
 */
final class Container implements ContainerInterface
{
    /** @var array<string, Definition> */
    private array $definitions = [];

    /** @var array<string, mixed> */
    private array $instances = [];

    /** @var array<string, true> */
    private array $building = [];

    /** @var array<string, list<\Closure(mixed, Container): mixed>> */
    private array $extenders = [];

    public function __construct()
    {
        $this->instances[self::class] = $this;
        $this->instances[ContainerInterface::class] = $this;
    }

    /**
     * Register how to build `$id`.
     *
     * @param string|\Closure(Container): mixed|null $concrete A class name, a factory, or null to build `$id` itself.
     */
    public function bind(string $id, string|\Closure|null $concrete = null, bool $shared = true): void
    {
        $this->definitions[$id] = new Definition($id, $concrete ?? $id, $shared, Source::capture());
        unset($this->instances[$id]);
    }

    /**
     * Register an object (or value) that already exists.
     */
    public function instance(string $id, mixed $value): void
    {
        $this->definitions[$id] = new Definition($id, static fn (): mixed => $value, true, Source::capture());
        $this->instances[$id] = $value;
    }

    /**
     * Change a service after it is built: the closure gets the service and returns it
     * (or a replacement). Used by packages to add to another package's registry, for
     * example console commands. Extenders run in the order they were added.
     *
     * @param \Closure(mixed, Container): mixed $extender
     */
    public function extend(string $id, \Closure $extender): void
    {
        if (array_key_exists($id, $this->instances) && $id !== self::class && $id !== ContainerInterface::class) {
            $this->instances[$id] = $extender($this->instances[$id], $this);
        }

        $this->extenders[$id][] = $extender;
    }

    public function has(string $id): bool
    {
        return isset($this->instances[$id])
            || isset($this->definitions[$id])
            || (class_exists($id) && (new \ReflectionClass($id))->isInstantiable());
    }

    public function get(string $id): mixed
    {
        if (array_key_exists($id, $this->instances)) {
            return $this->instances[$id];
        }

        $definition = $this->definitions[$id] ?? null;

        if (isset($this->building[$id])) {
            throw new ContainerException(sprintf(
                'Circular dependency while building "%s": %s.',
                $id,
                implode(' -> ', [...array_keys($this->building), $id]),
            ));
        }

        $this->building[$id] = true;

        try {
            $value = match (true) {
                $definition === null => $this->build($id),
                $definition->concrete instanceof \Closure => ($definition->concrete)($this),
                $definition->concrete === $id => $this->build($id),
                default => $this->get($definition->concrete),
            };

            foreach ($this->extenders[$id] ?? [] as $extender) {
                $value = $extender($value, $this);
            }
        } finally {
            unset($this->building[$id]);
        }

        if ($definition === null || $definition->shared) {
            $this->instances[$id] = $value;
        }

        return $value;
    }

    /**
     * Typed variant of get() for class and interface names.
     *
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    public function make(string $id): object
    {
        $value = $this->get($id);

        if (!$value instanceof $id) {
            throw new ContainerException(sprintf(
                'The container returned %s for "%s".',
                get_debug_type($value),
                $id,
            ));
        }

        return $value;
    }

    /**
     * Call a method, filling its parameters by name from `$named`, then by type from
     * `$typed` and the container, then from default values.
     *
     * Scalar values given by name are converted to the declared type (int, float, bool),
     * so route parameters like "42" arrive as `int $id`.
     *
     * @param array<string, mixed> $named
     * @param array<class-string, object> $typed
     */
    public function call(object $target, string $method, array $named = [], array $typed = []): mixed
    {
        if ($target instanceof \Closure && $method === '__invoke') {
            $reflection = new \ReflectionFunction($target);

            return $reflection->invokeArgs($this->resolveParameters($reflection, $named, $typed));
        }

        $reflection = new \ReflectionMethod($target, $method);

        return $reflection->invokeArgs($target, $this->resolveParameters($reflection, $named, $typed));
    }

    /**
     * Every explicit registration, for introspection.
     *
     * @return array<string, Definition>
     */
    public function definitions(): array
    {
        return $this->definitions;
    }

    private function build(string $class): object
    {
        if (!class_exists($class)) {
            throw NotFound::for($class);
        }

        $reflection = new \ReflectionClass($class);

        if (!$reflection->isInstantiable()) {
            throw NotFound::for($class);
        }

        $constructor = $reflection->getConstructor();

        if ($constructor === null) {
            return $reflection->newInstance();
        }

        return $reflection->newInstanceArgs($this->resolveParameters($constructor, [], []));
    }

    /**
     * @param array<string, mixed> $named
     * @param array<class-string, object> $typed
     * @return list<mixed>
     */
    private function resolveParameters(\ReflectionFunctionAbstract $function, array $named, array $typed): array
    {
        $arguments = [];

        foreach ($function->getParameters() as $parameter) {
            $arguments[] = $this->resolveParameter($function, $parameter, $named, $typed);
        }

        return $arguments;
    }

    /**
     * @param array<string, mixed> $named
     * @param array<class-string, object> $typed
     */
    private function resolveParameter(
        \ReflectionFunctionAbstract $function,
        \ReflectionParameter $parameter,
        array $named,
        array $typed,
    ): mixed {
        $type = $parameter->getType();

        if (array_key_exists($parameter->getName(), $named)) {
            return $this->convert($named[$parameter->getName()], $type);
        }

        $classType = $type instanceof \ReflectionNamedType && !$type->isBuiltin() ? $type->getName() : null;

        if ($classType !== null) {
            foreach ($typed as $object) {
                if ($object instanceof $classType) {
                    return $object;
                }
            }

            if ($this->has($classType)) {
                return $this->get($classType);
            }
        }

        if ($parameter->isDefaultValueAvailable()) {
            return $parameter->getDefaultValue();
        }

        if ($type !== null && $type->allowsNull()) {
            return null;
        }

        $owner = $function instanceof \ReflectionMethod
            ? $function->getDeclaringClass()->getName() . '::' . $function->getName()
            : $function->getName();

        throw new ContainerException(sprintf(
            'Cannot resolve parameter $%s of %s(): %s.',
            $parameter->getName(),
            $owner,
            $classType !== null ? sprintf('nothing is registered for %s', $classType) : 'give it a default value or bind it explicitly',
        ));
    }

    private function convert(mixed $value, ?\ReflectionType $type): mixed
    {
        if (!$type instanceof \ReflectionNamedType || !is_string($value)) {
            return $value;
        }

        return match ($type->getName()) {
            'int' => filter_var($value, FILTER_VALIDATE_INT) !== false ? (int) $value : $value,
            'float' => is_numeric($value) ? (float) $value : $value,
            'bool' => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $value,
            default => $value,
        };
    }
}
