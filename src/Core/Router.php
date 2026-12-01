<?php

declare(strict_types=1);

namespace App\Core;

use App\Http\Middleware\MiddlewareInterface;
use RuntimeException;

final class Router
{
    /**
     * @var list<array{
     *     methods: list<string>,
     *     pattern: string,
     *     regex: string,
     *     handler: array{0: class-string, 1: string}|callable,
     *     middleware: list<string|MiddlewareInterface>
     * }>
     */
    private array $routes = [];

    /** @var list<string|MiddlewareInterface> */
    private array $globalMiddleware = [];

    private string $groupPrefix = '';

    /** @var list<string|MiddlewareInterface> */
    private array $groupMiddleware = [];

    public function __construct(private readonly Container $container)
    {
    }

    public function addGlobalMiddleware(string|MiddlewareInterface $middleware): void
    {
        $this->globalMiddleware[] = $middleware;
    }

    /**
     * @param list<string|MiddlewareInterface> $middleware
     * @param callable(Router): void $callback
     */
    public function group(string $prefix, array $middleware, callable $callback): void
    {
        $previousPrefix = $this->groupPrefix;
        $previousMiddleware = $this->groupMiddleware;

        $this->groupPrefix = $previousPrefix . '/' . trim($prefix, '/');
        if ($this->groupPrefix !== '/') {
            $this->groupPrefix = rtrim($this->groupPrefix, '/');
        }
        $this->groupMiddleware = array_values(array_merge($previousMiddleware, $middleware));

        try {
            $callback($this);
        } finally {
            $this->groupPrefix = $previousPrefix;
            $this->groupMiddleware = $previousMiddleware;
        }
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     * @param list<string|MiddlewareInterface> $middleware
     */
    public function get(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add(['GET'], $pattern, $handler, $middleware);
    }

    /**
     * @param array{0: class-string, 1: string}|callable $handler
     * @param list<string|MiddlewareInterface> $middleware
     */
    public function post(string $pattern, array|callable $handler, array $middleware = []): void
    {
        $this->add(['POST'], $pattern, $handler, $middleware);
    }

    /**
     * @param list<string> $methods
     * @param array{0: class-string, 1: string}|callable $handler
     * @param list<string|MiddlewareInterface> $middleware
     */
    public function add(array $methods, string $pattern, array|callable $handler, array $middleware = []): void
    {
        $normalizedPattern = $this->normalizePattern($this->groupPrefix . '/' . ltrim($pattern, '/'));
        $normalizedMethods = array_values(array_unique(array_map('strtoupper', $methods)));

        $this->routes[] = [
            'methods' => $normalizedMethods,
            'pattern' => $normalizedPattern,
            'regex' => $this->compilePattern($normalizedPattern),
            'handler' => $handler,
            'middleware' => array_values(array_merge($this->groupMiddleware, $middleware)),
        ];
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method();
        $lookupMethod = $method === 'HEAD' ? 'GET' : $method;
        $path = $request->path();
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }

            if (!in_array($lookupMethod, $route['methods'], true)) {
                $allowedMethods = array_merge($allowedMethods, $route['methods']);
                continue;
            }

            $params = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $params[$key] = $value;
                }
            }

            $matchedRequest = $request->withRouteParams($params);
            $pipeline = array_merge($this->globalMiddleware, $route['middleware']);
            $coreHandler = fn (Request $req): Response => $this->invokeHandler($route['handler'], $req);

            $runner = array_reduce(
                array_reverse($pipeline),
                function (callable $next, string|MiddlewareInterface $middleware): callable {
                    return function (Request $req) use ($middleware, $next): Response {
                        $instance = is_string($middleware)
                            ? $this->container->make($middleware)
                            : $middleware;

                        if (!$instance instanceof MiddlewareInterface) {
                            throw new RuntimeException('Middleware must implement MiddlewareInterface.');
                        }

                        return $instance->process($req, $next);
                    };
                },
                $coreHandler
            );

            return $runner($matchedRequest);
        }

        if ($allowedMethods !== []) {
            $uniqueAllowed = array_values(array_unique($allowedMethods));
            throw HttpException::methodNotAllowed($uniqueAllowed);
        }

        throw HttpException::notFound();
    }

    /** @param array{0: class-string, 1: string}|callable $handler */
    private function invokeHandler(array|callable $handler, Request $request): Response
    {
        if (is_array($handler)) {
            [$controllerClass, $action] = $handler;
            $controller = $this->container->make($controllerClass);
            $response = $controller->{$action}($request);
        } else {
            $response = $handler($request);
        }

        if (!$response instanceof Response) {
            throw new RuntimeException('Route handler must return an instance of Response.');
        }

        return $response;
    }

    private function normalizePattern(string $pattern): string
    {
        $trimmed = '/' . trim($pattern, '/');
        return $trimmed === '/' ? '/' : rtrim($trimmed, '/');
    }

    private function compilePattern(string $pattern): string
    {
        if ($pattern === '/') {
            return '#^/$#';
        }

        $regex = preg_replace_callback(
            '/\{([a-zA-Z_][a-zA-Z0-9_]*)(?::([^}]+))?\}/',
            static function (array $matches): string {
                $name = $matches[1];
                $constraint = $matches[2] ?? '[^/]+';
                return '(?P<' . $name . '>' . $constraint . ')';
            },
            $pattern
        );

        return '#^' . $regex . '$#';
    }
}
