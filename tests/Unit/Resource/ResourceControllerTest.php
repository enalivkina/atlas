<?php

declare(strict_types=1);

namespace Atlas\tests\Unit\Resource;

use Atlas\Container\DIContainer;
use Atlas\EventDispatcher\Contract\EventDispatcherInterface;
use Atlas\EventDispatcher\EventDispatcher;
use Atlas\Http\Exceptions\HttpBadRequestException;
use Atlas\Http\ServerRequest;
use Atlas\Http\Stream;
use Atlas\Http\Uri;
use Atlas\Resource\AbstractResourceController;
use Atlas\Resource\Connection\Contract\DataBaseConnectionInterface;
use Atlas\Resource\Connection\FileDataBaseConnection;
use Atlas\Resource\Contract\ResourceDataFilterInterface;
use Atlas\Resource\Contract\ResourceWriterInterface;
use Atlas\Resource\File\ResourceDataFilter;
use Atlas\Resource\File\ResourceWriter;
use Atlas\Resource\FormRequest\Contract\FormRequestFactoryInterface;
use Atlas\Resource\FormRequest\FormRequestFactory;
use Atlas\Resource\Query\File\FileQueryBuilder;
use Atlas\Resource\Query\QueryBuilderInterface;
use Atlas\tests\Support\Container\ResetsContainerSingleton;
use Atlas\Validator\Contract\ValidatorInterface;
use Atlas\Validator\Validator;
use Codeception\PHPUnit\TestCase;
use Psr\Http\Message\ServerRequestInterface;

final class ResourceControllerTest extends TestCase
{
    use ResetsContainerSingleton;

    private string $path;

    protected function setUp(): void
    {
        $this->resetContainer();
        $this->path = tempnam(sys_get_temp_dir(), 'atlas-resource-');
        file_put_contents($this->path, '[]');
    }

    protected function tearDown(): void
    {
        foreach ([$this->path, $this->path . '.lock', $this->path . '.start'] as $path) {
            if (file_exists($path) === true) {
                unlink($path);
            }
        }

        $this->resetContainer();
    }

    public function testActionCreateHydratesFormAndPersistsFileResource(): void
    {
        $controller = $this->createController(['name' => 'Alice']);

        $response = $controller->actionCreate();
        $rows = json_decode(
            (string) file_get_contents($this->path),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        self::assertSame(201, $response->getStatusCode());
        self::assertCount(1, $rows);
        self::assertSame('Alice', $rows[0]['name']);
        self::assertSame(1, $rows[0]['id']);
    }

    public function testActionUpdateReturnsBadRequestWithJsonValidationErrors(): void
    {
        $controller = $this->createController(['name' => '']);

        try {
            $controller->actionUpdate(1);
            self::fail('Ожидалось HttpBadRequestException');
        } catch (HttpBadRequestException $exception) {
            $errors = json_decode($exception->getMessage(), true, flags: JSON_THROW_ON_ERROR);

            self::assertSame(400, $exception->getStatusCode());
            self::assertArrayHasKey('name', $errors);
            self::assertIsArray($errors['name']);
        }
    }

    public function testActionPatchReturnsBadRequestWithJsonValidationErrors(): void
    {
        $controller = $this->createController(['name' => '']);

        try {
            $controller->actionPatch(1);
            self::fail('Ожидалось HttpBadRequestException');
        } catch (HttpBadRequestException $exception) {
            $errors = json_decode($exception->getMessage(), true, flags: JSON_THROW_ON_ERROR);

            self::assertSame(400, $exception->getStatusCode());
            self::assertArrayHasKey('name', $errors);
            self::assertIsArray($errors['name']);
        }
    }

    public function testActionUpdateDoesNotRejectItsOwnUniqueValue(): void
    {
        file_put_contents($this->path, json_encode([
            ['id' => 1, 'name' => 'Alice', 'email' => 'alice@example.com'],
            ['id' => 2, 'name' => 'Bob', 'email' => 'bob@example.com'],
        ], JSON_THROW_ON_ERROR));
        $controller = $this->createController(
            ['name' => 'Alice', 'email' => 'alice@example.com'],
            [
                [['name'], 'required'],
                [['email'], ['unique', 'resource' => $this->path, 'target' => 'email']],
            ],
            ['id', 'name', 'email'],
        );

        $response = $controller->actionUpdate(1);

        self::assertSame(204, $response->getStatusCode());
    }

    private function createController(
        array $body,
        array $fieldRules = [[['name'], 'required']],
        array $accessibleFields = ['id', 'name'],
    ): AbstractResourceController {
        $container = DIContainer::create([
            'definitions' => [ValidatorInterface::class => Validator::class],
        ]);
        $request = $this->createRequest($body);
        $connection = new FileDataBaseConnection(['path' => $this->path]);
        $dataFilter = new ResourceDataFilter($connection, new FileQueryBuilder());
        $writer = new ResourceWriter($connection);
        $formRequestFactory = new FormRequestFactory($request, $container);
        $eventDispatcher = new EventDispatcher($container);

        $container->registerSingleton(
            DataBaseConnectionInterface::class,
            static fn() => $connection,
        );
        $container->registerSingleton(
            QueryBuilderInterface::class,
            static fn() => new FileQueryBuilder(),
        );

        return new class (
            $this->path,
            $dataFilter,
            $request,
            $formRequestFactory,
            $writer,
            $eventDispatcher,
            $fieldRules,
            $accessibleFields,
        ) extends AbstractResourceController {
            public function __construct(
                private readonly string $resourcePath,
                ResourceDataFilterInterface $resourceDataFilter,
                ServerRequestInterface $request,
                FormRequestFactoryInterface $formRequestFactory,
                ResourceWriterInterface $resourceWriter,
                EventDispatcherInterface $eventDispatcher,
                private readonly array $fieldRules,
                private readonly array $accessibleFields,
            ) {
                parent::__construct(
                    $resourceDataFilter,
                    $request,
                    $formRequestFactory,
                    $resourceWriter,
                    $eventDispatcher,
                );
            }

            protected function getResourceName(): string
            {
                return $this->resourcePath;
            }

            protected function getAccessibleFields(): array
            {
                return $this->accessibleFields;
            }

            protected function getAccessibleFilters(): array
            {
                return $this->accessibleFields;
            }

            protected function getFieldRules(): array
            {
                return $this->fieldRules;
            }
        };
    }

    private function createRequest(array $body): ServerRequestInterface
    {
        return (new ServerRequest(
            uri: new Uri('/users'),
            body: new Stream(''),
            method: 'POST',
        ))->withParsedBody($body);
    }
}
