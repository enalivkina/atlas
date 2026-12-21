<?php

declare(strict_types=1);

namespace Atlas\View;

final class View implements ViewRendererInterface
{
    public function __construct(
        private string $basePath = '...',
    ) {
        $this->setBasePath($basePath);
    }

    public function setBasePath(string $path): void
    {
        $resolvedPath = realpath($path);

        if ($resolvedPath === false) {
            throw new \RuntimeException("Каталог представлений не найден: {$path}");
        }

        if (is_dir($resolvedPath) === false) {
            throw new \RuntimeException("Каталог представлений не найден: {$path}");
        }

        $this->basePath = $resolvedPath === DIRECTORY_SEPARATOR
            ? DIRECTORY_SEPARATOR
            : rtrim($resolvedPath, '/\\');
    }

    public function render(string $view, array $params = []): string
    {
        $path = $this->basePath . '/' . ltrim($view, '/\\') . '.php';
        $resolvedPath = realpath($path);
        $basePrefix = rtrim($this->basePath, '/\\') . DIRECTORY_SEPARATOR;

        if ($resolvedPath === false) {
            throw new ViewNotFoundException($view);
        }

        if (is_file($resolvedPath) === false) {
            throw new ViewNotFoundException($view);
        }

        if (str_starts_with($resolvedPath, $basePrefix) === false) {
            throw new ViewNotFoundException($view);
        }

        ob_start();

        try {
            extract($params, EXTR_SKIP);
            require $resolvedPath;

            return ob_get_clean();
        } catch (\Throwable $exception) {
            ob_end_clean();

            throw $exception;
        }
    }
}
