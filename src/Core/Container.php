<?php

declare(strict_types=1);

namespace App\Core;

use ReflectionClass;
use ReflectionNamedType;
use RuntimeException;

final class Container
{
    /** @var array<string, callable|string> */
    private array $bindings = [];

    /** @var array<string, bool> */
    private array $singletons = [];

    /** @var array<string, object> */
    private array $instances = [];

    /** @var array<string, bool> */
    private array $resolving = [];

    public function bind(string $abstract, callable|string $concrete): void
    {
        $this->bindings[$abstract] = $concrete;
        unset($this->singletons[$abstract], $this->instances[$abstract]);
    }

    public function singleton(string $abstract, callable|string $concrete): void
    {
        $this->bindings[$abstract] = $concrete;
        $this->singletons[$abstract] = true;
        unset($this->instances[$abstract]);
    }

    public function instance(string $abstract, object $object): void
    {
        $this->instances[$abstract] = $object;
        $this->singletons[$abstract] = true;
    }

    public function has(string $abstract): bool
    {
        return isset($this->instances[$abstract]) || isset($this->bindings[$abstract]);
    }

    public function make(string $abstract): mixed
    {
        if (isset($this->instances[$abstract])) {
            return $this->instances[$abstract];
        }

        if (isset($this->resolving[$abstract])) {
            throw new RuntimeException(sprintf('Circular dependency detected while resolving "%s".', $abstract));
        }

        $concrete = $this->bindings[$abstract] ?? $abstract;

        $this->resolving[$abstract] = true;

        try {
            if (is_callable($concrete)) {
                $object = $concrete($this);
            } elseif (is_string($concrete) && class_exists($concrete)) {
                $object = $this->build($concrete);
            } else {
                throw new RuntimeException(sprintf('Unable to resolve container binding "%s".', $abstract));
            }
        } finally {
            unset($this->resolving[$abstract]);
        }

        if (($this->singletons[$abstract] ?? false) && is_object($object)) {
            $this->instances[$abstract] = $object;
        }

        return $object;
    }

    private function build(string $concrete): object
    {
        $reflection = new ReflectionClass($concrete);

        if (!$reflection->isInstantiable()) {
            throw new RuntimeException(sprintf('Class "%s" is not instantiable.', $concrete));
        }

        $constructor = $reflection->getConstructor();
        if ($constructor === null) {
            return $reflection->newInstance();
        }

        $arguments = [];
        foreach ($constructor->getParameters() as $parameter) {
            $type = $parameter->getType();

            if ($type instanceof ReflectionNamedType && !$type->isBuiltin()) {
                $arguments[] = $this->make($type->getName());
                continue;
            }

            if ($parameter->isDefaultValueAvailable()) {
                $arguments[] = $parameter->getDefaultValue();
                continue;
            }

            throw new RuntimeException(sprintf(
                'Cannot resolve primitive parameter "$%s" in "%s".',
                $parameter->getName(),
                $concrete
            ));
        }

        return $reflection->newInstanceArgs($arguments);
    }
}
