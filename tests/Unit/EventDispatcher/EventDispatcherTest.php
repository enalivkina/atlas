<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\EventDispatcher;

use ArrayObject;
use Atlas\Container\DIContainer;
use Atlas\EventDispatcher\ClosureObserver;
use Atlas\EventDispatcher\EventDispatcher;
use Atlas\EventDispatcher\Message;
use Atlas\tests\Support\Container\ResetsContainerSingleton;
use Codeception\PHPUnit\TestCase;

final class EventDispatcherTest extends TestCase
{
    use ResetsContainerSingleton;

    protected function setUp(): void
    {
        $this->resetContainer();
    }

    protected function tearDown(): void
    {
        $this->resetContainer();
    }

    public function testPassesMessageToObserver(): void
    {
        $dispatcher = $this->createDispatcher([ClosureObserver::class], $messages);
        $message = new Message(['id' => 7]);

        $dispatcher->trigger('user.created', $message);

        self::assertSame($message, $messages[0] ?? null);
    }

    public function testDoesNotAttachSameObserverTwice(): void
    {
        $dispatcher = $this->createDispatcher([ClosureObserver::class], $messages);

        $dispatcher->attach('user.created', ClosureObserver::class);
        $dispatcher->trigger('user.created', new Message());

        self::assertCount(1, $messages);
    }

    public function testDetachRemovesSelectedObserver(): void
    {
        $dispatcher = $this->createDispatcher([ClosureObserver::class], $messages);

        $dispatcher->detach('user.created', ClosureObserver::class);
        $dispatcher->trigger('user.created', new Message());

        self::assertCount(0, $messages);
    }

    public function testConfigureAttachesObservers(): void
    {
        $dispatcher = $this->createDispatcher([], $messages);
        $dispatcher->configure(['user.created' => ClosureObserver::class]);
        $dispatcher->trigger('user.created', new Message());

        self::assertCount(1, $messages);
    }

    /**
     * @param string[] $attachedObservers
     * @param array<int, Message> $messages
     */
    private function createDispatcher(
        array $attachedObservers,
        ?array &$messages,
    ): EventDispatcher {
        $messages = [];
        $container = DIContainer::create();
        $observer = new ClosureObserver(
            static function (Message $message) use (&$messages): void {
                $messages[] = $message;
            },
        );
        $container->registerSingleton(ClosureObserver::class, static fn() => $observer);
        $dispatcher = new EventDispatcher($container);

        foreach ($attachedObservers as $observerClass) {
            $dispatcher->attach('user.created', $observerClass);
        }

        return $dispatcher;
    }
}
