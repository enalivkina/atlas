<?php

declare(strict_types=1);

namespace Atlas\Resource\FormRequest;

use Atlas\Container\ContainerInterface;
use Atlas\Resource\FormRequest\Contract\FormRequestFactoryInterface;
use Atlas\Resource\FormRequest\Contract\FormRequestInterface;
use InvalidArgumentException;
use Psr\Http\Message\ServerRequestInterface;

final readonly class FormRequestFactory implements FormRequestFactoryInterface
{
    public function __construct(
        private ServerRequestInterface $request,
        private ContainerInterface $container,
    ) {}

    public function create(string $formClassName): FormRequestInterface
    {
        if (is_subclass_of($formClassName, FormRequestInterface::class) === false) {
            throw new InvalidArgumentException(
                $formClassName . ' должен реализовывать интерфейс ' . FormRequestInterface::class,
            );
        }

        $form = $this->container->get($formClassName);

        if ($form instanceof AbstractFormRequest === false) {
            throw new InvalidArgumentException(
                $formClassName . ' должен наследовать ' . AbstractFormRequest::class,
            );
        }

        $form->hydrateFromRequest($this->request);

        return $form;
    }
}
