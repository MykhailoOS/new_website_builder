<?php

namespace JustSite\Core;

use Closure;
use JustSite\Exceptions\HttpException;

class Router
{
    /** @var array<string, array<string, Closure>> */
    private array $routes = [];

    public function register(string $action, Closure $handler, array $methods = ['POST']): void
    {
        foreach ($methods as $method) {
            $method = strtoupper($method);
            $this->routes[$method][$action] = $handler;
        }
    }

    public function dispatch(string $action, string $method, Request $request)
    {
        $method = strtoupper($method);
        if (!isset($this->routes[$method][$action])) {
            throw HttpException::notFound('Unknown action: ' . $action);
        }
        $handler = $this->routes[$method][$action];
        return $handler($request);
    }
}
