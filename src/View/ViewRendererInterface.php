<?php

declare(strict_types=1);

namespace Atlas\View;

interface ViewRendererInterface
{
    public function render(string $view, array $params = []): string;

    public function setBasePath(string $path): void;
}
