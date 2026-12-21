<?php

declare(strict_types=1);

namespace Atlas\Queue;

final readonly class Queue
{
    public function __construct(
        private RedisClient $redis,
        private string $name,
    ) {}

    public function push(JobInterface $job): void
    {
        $this->redis->push(
            $this->name,
            serialize($job),
        );
    }

    public function pop(): ?JobInterface
    {
        $payload = $this->redis->pop($this->name);

        if ($payload === null) {
            return null;
        }

        $allowedClasses = $this->getAllowedClasses($payload);

        if ($allowedClasses === null) {
            return null;
        }

        $job = unserialize($payload, ['allowed_classes' => $allowedClasses]);

        if ($job instanceof JobInterface === true) {
            return $job;
        }

        return null;
    }

    private function getAllowedClasses(string $payload): ?array
    {
        $preview = @unserialize($payload, ['allowed_classes' => false]);

        if ($preview === false) {
            return null;
        }

        $classes = [];
        $visited = [];
        $this->collectObjectClasses($preview, $classes, $visited);
        $allowedClasses = [];

        foreach (array_keys($classes) as $className) {
            if (is_subclass_of($className, JobInterface::class) === false) {
                return null;
            }

            $allowedClasses[] = $className;
        }

        return $allowedClasses;
    }

    private function collectObjectClasses(mixed $value, array &$classes, array &$visited): void
    {
        if (is_array($value) === true) {
            foreach ($value as $item) {
                $this->collectObjectClasses($item, $classes, $visited);
            }

            return;
        }

        if (is_object($value) === false) {
            return;
        }

        $objectId = spl_object_id($value);

        if (isset($visited[$objectId]) === true) {
            return;
        }

        $visited[$objectId] = true;
        $properties = get_object_vars($value);
        $className = $properties['__PHP_Incomplete_Class_Name'] ?? null;

        if (is_string($className) === true) {
            $classes[$className] = true;
        }

        foreach ($properties as $propertyValue) {
            $this->collectObjectClasses($propertyValue, $classes, $visited);
        }
    }
}
