<?php

declare(strict_types=1);

namespace Atlas\tests\Support\Http\Route;

use Psr\Http\Message\ServerRequestInterface;

final class RequestController
{
    public function __construct(
        private readonly ServerRequestInterface $request,
    ) {}

    public function index(): string
    {
        return $this->request->getHeaderLine('X-Request');
    }
}
