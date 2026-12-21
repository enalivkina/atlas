<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Resource\FormRequest;

use Atlas\Container\DIContainer;
use Atlas\Http\ServerRequest;
use Atlas\Http\Stream;
use Atlas\Http\Uri;
use Atlas\Resource\FormRequest\FormRequest;
use Atlas\Resource\FormRequest\FormRequestFactory;
use Atlas\tests\Support\Container\ResetsContainerSingleton;
use Atlas\Validator\Contract\ValidatorInterface;
use Atlas\Validator\Validator;
use Codeception\PHPUnit\TestCase;
use Psr\Http\Message\ServerRequestInterface;

final class FormRequestFactoryTest extends TestCase
{
    use ResetsContainerSingleton;

    private ServerRequestInterface $request;

    protected function setUp(): void
    {
        $this->resetContainer();
    }

    protected function tearDown(): void
    {
        $this->resetContainer();
    }

    public function testHydratesAndValidatesFieldsFromParsedBody(): void
    {
        $factory = $this->createFactory(['name' => 'Alice']);
        $form = $factory->create(FormRequest::class);
        $form->addRule(['name'], 'required');
        $form->addRule(['name'], ['string', 'min' => 2]);
        $form->hydrateFromRequest($this->request);

        self::assertInstanceOf(FormRequest::class, $form);
        self::assertSame('Alice', $form->get('name'));
        self::assertSame(['name' => 'Alice'], $form->getValues());
        self::assertTrue($form->has('name'));

        $form->validate();

        self::assertFalse($form->hasErrors());
    }

    public function testCollectsValidationErrorsForHydratedField(): void
    {
        $factory = $this->createFactory(['name' => 'A']);
        $form = $factory->create(FormRequest::class);
        $form->addRule(['name'], ['string', 'min' => 2]);
        $form->hydrateFromRequest($this->request);

        $form->validate();

        self::assertTrue($form->hasErrors());
        self::assertArrayHasKey('name', $form->getErrors());
    }

    public function testHydratesFieldFromObjectBody(): void
    {
        $this->request = $this->createRequest((object) ['name' => 'Alice']);
        $container = DIContainer::create([
            'definitions' => [ValidatorInterface::class => Validator::class],
        ]);
        $factory = new FormRequestFactory($this->request, $container);

        $form = $factory->create(FormRequest::class);
        $form->addRule(['name'], 'required');
        $form->hydrateFromRequest($this->request);

        self::assertInstanceOf(FormRequest::class, $form);
        self::assertSame('Alice', $form->get('name'));
    }

    private function createFactory(array $body): FormRequestFactory
    {
        $container = DIContainer::create([
            'definitions' => [ValidatorInterface::class => Validator::class],
        ]);

        $this->request = $this->createRequest($body);

        return new FormRequestFactory($this->request, $container);
    }

    private function createRequest(array|object $body): ServerRequestInterface
    {
        return (new ServerRequest(
            uri: new Uri('/users'),
            body: new Stream(''),
            method: 'POST',
        ))->withParsedBody($body);
    }
}
