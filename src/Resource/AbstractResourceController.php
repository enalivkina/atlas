<?php

declare(strict_types=1);

namespace Atlas\Resource;

use Atlas\EventDispatcher\Contract\EventDispatcherInterface;
use Atlas\EventDispatcher\Message;
use Atlas\Http\Exceptions\HttpBadRequestException;
use Atlas\Http\Exceptions\HttpForbiddenException;
use Atlas\Http\Exceptions\HttpNotFoundException;
use Atlas\Http\Response\CreateResponse;
use Atlas\Http\Response\DeleteResponse;
use Atlas\Http\Response\JsonResponse;
use Atlas\Http\Response\PatchResponse;
use Atlas\Http\Response\UpdateResponse;
use Atlas\Resource\Contract\ResourceDataFilterInterface;
use Atlas\Resource\Contract\ResourceWriterInterface;
use Atlas\Resource\Enum\ResourceActionType;
use Atlas\Resource\Enum\ResourceEvent;
use Atlas\Resource\FormRequest\AbstractFormRequest;
use Atlas\Resource\FormRequest\Contract\FormRequestFactoryInterface;
use Atlas\Resource\FormRequest\FormRequest;
use InvalidArgumentException;
use Psr\Http\Message\ServerRequestInterface;

abstract class AbstractResourceController
{
    public function __construct(
        protected ResourceDataFilterInterface $resourceDataFilter,
        protected ServerRequestInterface $request,
        protected FormRequestFactoryInterface $formRequestFactory,
        protected ResourceWriterInterface $resourceWriter,
        protected EventDispatcherInterface $eventDispatcher,
    ) {
        $this->resourceDataFilter
            ->setResourceName($this->getResourceName())
            ->setAccessibleFields($this->getAccessibleFields())
            ->setAccessibleFilters($this->getAccessibleFilters())
            ->setRelationships($this->getRelationships());

        $this->resourceWriter
            ->setResourceName($this->getResourceName())
            ->setAccessibleFields($this->getAccessibleFields());
    }

    protected function getForms(): array
    {
        return [
            ResourceActionType::CREATE->value => [FormRequest::class, $this->getFieldRules()],
            ResourceActionType::UPDATE->value => [FormRequest::class, $this->getFieldRules()],
            ResourceActionType::PATCH->value => [FormRequest::class, $this->getFieldRules()],
        ];
    }

    protected function getAvailableActions(): array
    {
        return [
            ResourceActionType::INDEX,
            ResourceActionType::VIEW,
            ResourceActionType::CREATE,
            ResourceActionType::UPDATE,
            ResourceActionType::PATCH,
            ResourceActionType::DELETE,
        ];
    }

    protected function getFieldRules(): array
    {
        return [];
    }

    protected function getRelationships(): array
    {
        return [];
    }

    abstract protected function getResourceName(): string;

    abstract protected function getAccessibleFields(): array;

    abstract protected function getAccessibleFilters(): array;

    private function checkCallAvailability(ResourceActionType $actionType): void
    {
        if (in_array($actionType, $this->getAvailableActions(), true) === false) {
            throw new HttpForbiddenException("Метод {$actionType->value} запрещен");
        }
    }

    public function actionList(): JsonResponse
    {
        $this->checkCallAvailability(ResourceActionType::INDEX);

        $conditions = $this->request->getQueryParams();

        $this->eventDispatcher->trigger(ResourceEvent::LIST_REQUEST->value, new Message([
            'resource' => $this->getResourceName(),
            'filters' => $conditions['filter'] ?? null,
            'fields' => $conditions['fields'] ?? $this->getAccessibleFields(),
        ]));

        $data = $this->resourceDataFilter->filterAll($this->request->getQueryParams());

        return new JsonResponse($data);
    }

    public function actionView(int $id): JsonResponse
    {
        $this->checkCallAvailability(ResourceActionType::VIEW);

        $conditions = $this->request->getQueryParams();
        $conditions['filter'] = ['id' => ['$eq' => $id]];

        $this->eventDispatcher->trigger(ResourceEvent::VIEW_REQUEST->value, new Message([
            'resource' => $this->getResourceName(),
            'id' => $id,
            'fields' => $conditions['fields'] ?? $this->getAccessibleFields(),
        ]));

        $data = $this->resourceDataFilter->filterOne($conditions);

        return new JsonResponse($data);
    }

    public function actionCreate(): CreateResponse
    {
        $this->checkCallAvailability(ResourceActionType::CREATE);

        $form = $this->buildForm(ResourceActionType::CREATE->value);

        $form->validate();

        if (empty($form->getErrors()) === false) {
            throw new HttpBadRequestException(json_encode($form->getErrors(), JSON_UNESCAPED_UNICODE));
        }

        $this->eventDispatcher->trigger(ResourceEvent::BEFORE_CREATE->value, new Message([
            'resource' => $this->getResourceName(),
            'values' => $form->getValues(),
        ]));

        try {
            $createdId = $this->resourceWriter->create($form->getValues());
        } catch (InvalidArgumentException $exception) {
            throw new HttpBadRequestException($exception->getMessage());
        }

        $this->eventDispatcher->trigger(ResourceEvent::CREATED->value, new Message([
            'resource' => $this->getResourceName(),
            'id' => $createdId,
            'values' => $form->getValues(),
        ]));

        return new CreateResponse((string) $createdId);
    }

    public function actionUpdate(int $id): UpdateResponse
    {
        $this->checkCallAvailability(ResourceActionType::UPDATE);

        $form = $this->buildForm(ResourceActionType::UPDATE->value);
        $form->setExcludedId($id);

        $form->validate();

        if (empty($form->getErrors()) === false) {
            throw new HttpBadRequestException(json_encode($form->getErrors(), JSON_UNESCAPED_UNICODE));
        }

        $this->eventDispatcher->trigger(ResourceEvent::BEFORE_UPDATE->value, new Message([
            'resource' => $this->getResourceName(),
            'id' => $id,
            'values' => $form->getValues(),
        ]));

        try {
            $rowsCount = $this->resourceWriter->update($id, $form->getValues());
        } catch (InvalidArgumentException $exception) {
            throw new HttpBadRequestException($exception->getMessage());
        }

        if ($rowsCount === 0) {
            throw new HttpNotFoundException();
        }

        $this->eventDispatcher->trigger(ResourceEvent::UPDATED->value, new Message([
            'resource' => $this->getResourceName(),
            'id' => $id,
            'values' => $form->getValues(),
        ]));

        return new UpdateResponse();
    }

    public function actionPatch(int $id): PatchResponse
    {
        $this->checkCallAvailability(ResourceActionType::PATCH);

        $form = $this->buildForm(ResourceActionType::PATCH->value);

        $form->setExcludedId($id);
        $form->setSkipEmptyValues();

        $form->validate();

        if (empty($form->getErrors()) === false) {
            throw new HttpBadRequestException(json_encode($form->getErrors(), JSON_UNESCAPED_UNICODE));
        }

        $this->eventDispatcher->trigger(ResourceEvent::BEFORE_UPDATE->value, new Message([
            'resource' => $this->getResourceName(),
            'id' => $id,
            'values' => $form->getValues(),
        ]));

        try {
            $rowsCount = $this->resourceWriter->patch($id, $form->getValues());
        } catch (InvalidArgumentException $exception) {
            throw new HttpBadRequestException($exception->getMessage());
        }

        if ($rowsCount === 0) {
            throw new HttpNotFoundException();
        }

        $this->eventDispatcher->trigger(ResourceEvent::UPDATED->value, new Message([
            'resource' => $this->getResourceName(),
            'id' => $id,
            'values' => $form->getValues(),
        ]));

        return new PatchResponse();
    }

    public function actionDelete(int $id): DeleteResponse
    {
        $this->checkCallAvailability(ResourceActionType::DELETE);

        $this->eventDispatcher->trigger(ResourceEvent::BEFORE_DELETE->value, new Message([
            'resource' => $this->getResourceName(),
            'id' => $id,
        ]));

        $rowsCount = $this->resourceWriter->delete($id);

        if ($rowsCount === 0) {
            throw new HttpNotFoundException();
        }

        $this->eventDispatcher->trigger(ResourceEvent::DELETED->value, new Message([
            'resource' => $this->getResourceName(),
            'id' => $id,
        ]));

        return new DeleteResponse();
    }

    private function buildForm(string $action): AbstractFormRequest
    {
        $formParams = $this->getForms()[$action] ?? null;

        if (is_array($formParams) === true && count($formParams) === 2) {
            $form = $this->formRequestFactory->create($formParams[0]);

            foreach ($formParams[1] as $rule) {
                if (count($rule) !== 2) {
                    throw new InvalidArgumentException('Правила должны быть заданы в формате [[аттрибуты], правило]');
                }

                $form->addRule($rule[0], $rule[1]);
            }

            if ($form instanceof AbstractFormRequest === false) {
                throw new InvalidArgumentException('Форма должна наследовать AbstractFormRequest');
            }

            $form->hydrateFromRequest($this->request);

            return $form;
        }

        if (is_string($formParams) === true) {
            $form = $this->formRequestFactory->create($formParams);

            if ($form instanceof AbstractFormRequest === false) {
                throw new InvalidArgumentException('Форма должна наследовать AbstractFormRequest');
            }

            return $form;
        }

        throw new InvalidArgumentException('Форма должна быть задана либо строкой имя класса либо массивом [имя класса, набор правил]');
    }
}
