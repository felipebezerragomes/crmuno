<?php

declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $path, callable|array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    private function add(string $method, string $path, callable|array $handler): void
    {
        $path = $this->normalizePath($path);
        [$regex, $params] = $this->compilePath($path);

        $this->routes[$method][] = [
            'path' => $path,
            'regex' => $regex,
            'params' => $params,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = $this->normalizePath(parse_url($uri, PHP_URL_PATH) ?: '/');
        $method = strtoupper($method);
        $matchedRoute = null;
        $routeParams = [];

        foreach ($this->routes[$method] ?? [] as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            $matchedRoute = $route;

            foreach ($route['params'] as $name) {
                $routeParams[$name] = $matches[$name] ?? null;
            }

            break;
        }

        if ($matchedRoute === null) {
            http_response_code(404);
            Response::plain('Página não encontrada.');

            return;
        }

        $this->execute($matchedRoute['handler'], $routeParams);
    }

    private function normalizePath(string $path): string
    {
        $path = '/' . trim($path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    private function compilePath(string $path): array
    {
        $params = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', function (array $matches) use (&$params): string {
            $params[] = $matches[1];

            return '(?P<' . $matches[1] . '>[^/]+)';
        }, $path);

        return ['#^' . $regex . '$#', $params];
    }

    private function execute(callable|array $handler, array $routeParams = []): void
    {
        if (is_array($handler)) {
            [$class, $action] = $handler;
            $controller = new $class();
            $callable = [$controller, $action];
            $reflection = new \ReflectionMethod($controller, $action);
        } else {
            $callable = $handler;
            $reflection = new \ReflectionFunction($handler);
        }

        if ($reflection->getNumberOfParameters() > 0) {
            $callable(new Request($routeParams));

            return;
        }

        $callable();
    }
}
