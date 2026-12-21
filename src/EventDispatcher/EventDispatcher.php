<?php

declare(strict_types=1);

namespace Atlas\EventDispatcher;

use Atlas\Container\ContainerInterface;
use Atlas\EventDispatcher\Contract\EventDispatcherInterface;
use Atlas\EventDispatcher\Contract\ObserverInterface;
use InvalidArgumentException;

final class EventDispatcher implements EventDispatcherInterface
{
    private array $observers = [];

    public function __construct(private readonly ContainerInterface $container) {}

    public function configure(array $config): void
    {
        foreach ($config as $eventName => $observers) {
            if (is_string($observers) === true) {
                $this->configureEvent((string) $eventName, [$observers]);

                continue;
            }

            if (is_array($observers) === false) {
                throw new InvalidArgumentException("Наблюдатели события '{$eventName}' должны быть массивом");
            }

            $this->configureEvent((string) $eventName, $observers);
        }
    }

    private function configureEvent(string $eventName, array $observers): void
    {
        foreach ($observers as $observer) {
            if (is_string($observer) === false) {
                throw new InvalidArgumentException("Наблюдатель события '{$eventName}' должен быть классом");
            }

            $this->attach($eventName, $observer);
        }
    }

    public function attach(string $eventName, string $observer): void
    {
        if (is_subclass_of($observer, ObserverInterface::class) === false) {
            throw new InvalidArgumentException("Наблюдатель '{$observer}' должен реализовывать ObserverInterface");
        }

        if (in_array($observer, $this->observers[$eventName] ?? [], true) === true) {
            return;
        }

        $this->observers[$eventName][] = $observer;
    }

    public function detach(string $eventName, string $observer): void
    {
        if (isset($this->observers[$eventName]) === false) {
            return;
        }

        $key = array_search($observer, $this->observers[$eventName], true);

        if ($key === false) {
            return;
        }

        unset($this->observers[$eventName][$key]);

        if ($this->observers[$eventName] === []) {
            unset($this->observers[$eventName]);
        }
    }

    public function trigger(string $eventName, Message $message): void
    {
        foreach ($this->observers[$eventName] ?? [] as $observerClass) {
            $observer = $this->container->get($observerClass);

            if ($observer instanceof ObserverInterface === false) {
                throw new InvalidArgumentException(
                    "Наблюдатель '{$observerClass}' должен реализовывать ObserverInterface",
                );
            }

            $observer->observe($message);
        }
    }
}
