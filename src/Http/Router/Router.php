<?php

declare(strict_types=1);

namespace Atlas\Http\Router;

use Atlas\Container\ContainerInterface;
use Atlas\Http\Exceptions\HttpBadRequestException;
use Atlas\Http\Exceptions\HttpNotFoundException;
use Atlas\Http\Router\Contract\HttpRouterInterface;
use Atlas\Http\Router\Contract\MiddlewareAssignable;
use Atlas\Validator\Contract\ValidatorInterface;
use Atlas\Validator\Exception\ValidationException;
use InvalidArgumentException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class Router implements HttpRouterInterface, MiddlewareAssignable
{
    private array $routes = [];
    private array $middlewares = [];
    private array $groupStack = [];

    public function __construct(
        private readonly ContainerInterface $container,
        private readonly ValidatorInterface $validator,
    ) {}

    public function addMiddleware(callable|string $middleware): MiddlewareAssignable
    {
        $this->middlewares[] = $middleware;

        return $this;
    }

    public function get(string $route, string|callable $handler): Route
    {
        return $this->add('GET', $route, $handler);
    }

    public function post(string $route, string|callable $handler): Route
    {
        return $this->add('POST', $route, $handler);
    }

    public function put(string $route, string|callable $handler): Route
    {
        return $this->add('PUT', $route, $handler);
    }

    public function patch(string $route, string|callable $handler): Route
    {
        return $this->add('PATCH', $route, $handler);
    }

    public function delete(string $route, string|callable $handler): Route
    {
        return $this->add('DELETE', $route, $handler);
    }

    public function group(string $name, callable $set): RouteGroup
    {
        $group = new RouteGroup($name);

        $this->groupStack[] = $group;

        $set($this);

        return array_pop($this->groupStack);
    }

    public function add(string $method, string $route, string|callable $handler): Route
    {
        $method = strtoupper($method);
        $fullPath = $this->buildFullPath($route);
        $regex = $this->buildRegexPath($fullPath);

        $route = new Route(
            $method,
            $fullPath,
            $regex,
            $this->resolveHandler($handler),
            [],
            $this->prepareParams($fullPath),
            $this->groupStack,
        );

        $this->routes[$method][$fullPath] = $route;

        return $route;
    }

    public function has(string $method, string $path): bool
    {
        $method = strtoupper($method);

        if (isset($this->routes[$method]) === false) {
            return false;
        }

        foreach ($this->routes[$method] as $possibleRoute) {
            if (preg_match($possibleRoute->regex, $path) === 1) {
                return true;
            }
        }

        return false;
    }

    public function dispatch(ServerRequestInterface $request, ResponseInterface $response): mixed
    {
        $method = strtoupper($request->getMethod());
        $path = $request->getUri()->getPath();

        if ($this->has($method, $path) === false) {
            throw new HttpNotFoundException("Маршрут не найден: {$method} {$path}");
        }

        foreach ($this->routes[$method] as $possibleRoute) {
            if (preg_match($possibleRoute->regex, $path, $matches) === 1) {
                $route = $possibleRoute;
                $pathParams = array_filter(
                    $matches,
                    fn($key) => is_int($key) === false,
                    ARRAY_FILTER_USE_KEY,
                );
                $pathParams = array_map('urldecode', $pathParams);

                break;
            }
        }

        $request = $request->withAttribute('pathParams', $pathParams);

        $params = $this->mapParams(array_merge($request->getQueryParams(), $pathParams), $route->params);

        $middlewares = $this->middlewares;

        foreach ($route->groupStack as $group) {
            $middlewares = array_merge($middlewares, $group->getMiddlewares());
        }

        $middlewares = array_merge($middlewares, $route->middlewares);

        $handlerResult = null;

        $handler = function (
            RequestInterface $request,
            ResponseInterface $response,
        ) use ($route, $params, &$handlerResult): void {
            $handlerArguments = array_merge($params, [
                'request' => $request,
                'response' => $response,
            ]);

            if (is_string($route->handler[0]) === true) {
                $controller = $this->container->build($route->handler[0], [
                    'request' => $request,
                    'response' => $response,
                ]);
                $handlerResult = $this->container->call(
                    $controller,
                    $route->handler[1],
                    $handlerArguments,
                );

                return;
            }

            $handlerResult = $this->container->call(
                $route->handler[0],
                $route->handler[1],
                $handlerArguments,
            );
        };

        $middlewareChain = array_reduce(
            array_reverse($middlewares),
            function (callable $next, string|callable $middleware): callable {
                return function (
                    RequestInterface $request,
                    ResponseInterface $response,
                ) use ($middleware, $next): void {
                    $this->container->call($middleware, '__invoke', [
                        'request' => $request,
                        'response' => $response,
                        'next' => $next,
                    ]);
                };
            },
            $handler,
        );

        $this->container->call($middlewareChain, '__invoke', [
            'request' => $request,
            'response' => $response,
        ]);

        return $handlerResult;
    }

    private function resolveHandler(callable|string|array $handler): array
    {
        if (is_callable($handler) === true) {
            return [$handler(...), '__invoke'];
        }

        if (is_array($handler) === true) {
            return $handler;
        }

        if (str_contains($handler, '::') === true) {
            $parts = explode('::', $handler, 2);

            if (count($parts) !== 2) {
                throw new InvalidArgumentException("Неймспейс класса должен быть в формате 'Неймспейс::метод'");
            }

            return $parts;
        }

        throw new InvalidArgumentException("Обработчик должен быть коллбеком или неймспейсом класса в формате 'Неймспейс::метод'");
    }

    private function prepareParams(string $route): array
    {
        preg_match_all('/\{(\??):(\w+)(?:\|(\w+))?(?:=(\w+))?}/', $route, $matches, PREG_SET_ORDER);

        $params = [];

        foreach ($matches as $match) {
            $params[] = [
                'name' => $match[2],
                'type' => $match[3] ?? 'string',
                'required' => $match[1] !== '?',
                'default' => $match[4] ?? null,
            ];
        }

        return $params;
    }

    private function mapParams(array $queryParams, array $params): array
    {
        $result = [];

        foreach ($params as $param) {
            $name = $param['name'];
            $value = $queryParams[$name] ?? $param['default'];

            if ($value === null && $param['required'] === true) {
                throw new HttpBadRequestException("Отсутствует обязательный параметр: {$name}");
            }

            if ($value !== null) {
                $value = $this->validateParams($value, $param['type'], $name);
            }

            $result[$name] = $value;
        }

        return $result;
    }

    private function validateParams(mixed $value, string $type, string $name): mixed
    {
        try {
            $this->validator->validate($value, $type);

            return $value;
        } catch (ValidationException $e) {
            throw new HttpBadRequestException(
                "Ошибка валидации параметра '{$name}': " . $e->getMessage(),
            );
        }
    }

    private function buildFullPath(string $route): string
    {
        $pathOnly = $this->stripQueryString($route);

        if ($this->groupStack === []) {
            return $pathOnly;
        }

        $fullPath = '';

        foreach ($this->groupStack as $group) {
            $fullPath .= '/' . $group->getName();
        }

        return $fullPath . $pathOnly;
    }

    private function buildRegexPath(string $routeTemplate): string
    {
        $routeTemplate = $this->stripQueryString($routeTemplate);
        $pattern = '/\{(\??):(\w+)(?:\|(\w+))?(?:=(\w+))?}/';
        $matches = [];
        preg_match_all($pattern, $routeTemplate, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        $regex = '';
        $offset = 0;

        foreach ($matches as $match) {
            $placeholder = $match[0][0];
            $placeholderOffset = $match[0][1];
            $literal = substr($routeTemplate, $offset, $placeholderOffset - $offset);
            $offset = $placeholderOffset + strlen($placeholder);
            $isOptional = $match[1][0] === '?';
            $name = $match[2][0];

            if ($isOptional === true && str_ends_with($literal, '/') === true) {
                $regex .= preg_quote(substr($literal, 0, -1), '#');
                $regex .= '(?:/(?P<' . $name . '>[^/]+))?';
                continue;
            }

            $regex .= preg_quote($literal, '#');
            $parameter = '(?P<' . $name . '>[^/]+)';
            $regex .= $isOptional === true ? '(?:' . $parameter . ')?' : $parameter;
        }

        $regex .= preg_quote(substr($routeTemplate, $offset), '#');

        return '#^' . $regex . '$#';
    }

    private function stripQueryString(string $route): string
    {
        return preg_replace('/(?<!\{)\?.*$/s', '', $route) ?? $route;
    }

    public function addResource(string $name, string $controller, array $config = []): void
    {
        (new Resource($name, $controller, $config))->build($this);
    }
}
