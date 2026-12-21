<?php

declare(strict_types=1);

namespace Atlas\Container;

final class DIContainer implements ContainerInterface
{
    private static ?self $instance = null;
    private array $singletons = [];
    private array $singletonArguments = [];

    protected function __construct(private array $config = []) {}

    public function __clone(): void
    {
        throw new \LogicException('Клонирование запрещено');
    }

    public static function create(array $config = []): self
    {
        if (self::$instance !== null) {
            throw new \LogicException('Запрещено повторное создание');
        }

        self::$instance = new self($config);

        return self::$instance;
    }

    public function build(string $dependencyName, array $args = []): object
    {
        if ($dependencyName === ContainerInterface::class || $dependencyName === self::class) {
            return $this;
        }

        $dependency = $dependencyName;

        if ($this->has($dependencyName) === true) {
            $dependency = $this->config['definitions'][$dependencyName] ?? $this->config['singletons'][$dependencyName];
        }

        if (is_callable($dependency) === true) {
            return $this->call($dependency, '__invoke', $args);
        }

        $reflection = new \ReflectionClass($dependency);

        if ($reflection->hasMethod('__construct') === false) {
            return $reflection->newInstance();
        }

        $parameters = $reflection->getConstructor()->getParameters();
        $dependencies = $this->resolveParameterDependencies($parameters, $args);

        return $reflection->newInstanceArgs($dependencies);
    }

    public function call(object|string $handler, string $method, array $args = []): mixed
    {
        $object = (is_string($handler) === true) ? $this->get($handler) : $handler;
        $reflection = new \ReflectionMethod($object, $method);
        $dependencies = $this->resolveParameterDependencies($reflection->getParameters(), $args);

        return $reflection->invokeArgs($object, $dependencies);
    }

    public function get(string $id): object
    {
        if ($id === ContainerInterface::class) {
            return $this;
        }

        if (array_key_exists($id, $this->config['singletons'] ?? []) === true) {
            if (array_key_exists($id, $this->singletons) === false) {
                $this->singletons[$id] = $this->build($id, $this->singletonArguments[$id] ?? []);
            }

            return $this->singletons[$id];
        }

        if (array_key_exists($id, $this->config['definitions'] ?? []) === false && class_exists($id) === false) {
            throw new DependencyNotFoundException($id);
        }

        return $this->build($id);
    }

    public function has(string $id): bool
    {
        return array_key_exists($id, $this->config['singletons'] ?? []) === true
            || array_key_exists($id, $this->config['definitions'] ?? []) === true;
    }

    private function resolveParameterDependencies(array $parameters, array $args): array
    {
        $dependencies = [];

        foreach ($parameters as $param) {
            $name = $param->getName();
            $type = $param->getType();

            if ($param->isVariadic() === true) {
                $dependencies = array_merge(
                    $dependencies,
                    $this->resolveVariadicDependencies($param, $args),
                );

                continue;
            }

            if (array_key_exists($name, $args) === true) {
                $dependencies[] = $this->tryCastingType($type, $args[$name]);

                continue;
            }

            if ($param->isDefaultValueAvailable() === true) {
                $dependencies[] = $param->getDefaultValue();

                continue;
            }

            if ($type instanceof \ReflectionNamedType && $type->isBuiltin() === false) {
                $dependencies[] = $this->get($type->getName());

                continue;
            }

            throw new DependencyNotFoundException($name);
        }

        return $dependencies;
    }

    private function resolveVariadicDependencies(
        \ReflectionParameter $parameter,
        array $args,
    ): array {
        $name = $parameter->getName();

        if (array_key_exists($name, $args) === false) {
            return [];
        }

        $values = is_array($args[$name]) === true ? $args[$name] : [$args[$name]];
        $dependencies = [];

        foreach ($values as $value) {
            $dependencies[] = $this->tryCastingType($parameter->getType(), $value);
        }

        return $dependencies;
    }

    private function tryCastingType(\ReflectionType|null $type, mixed $value): mixed
    {
        if (
            $type instanceof \ReflectionNamedType === false
            || $type->isBuiltin() === false
            || $type->getName() === gettype($value)
            || $type->getName() === 'callable'
        ) {
            return $value;
        }

        settype($value, $type->getName());

        return $value;
    }

    public function registerSingleton(string $id, string|callable $dependency, array $args = []): void
    {
        $this->config['singletons'][$id] = $dependency;
        $this->singletonArguments[$id] = $args;
        unset($this->singletons[$id]);
    }
}
