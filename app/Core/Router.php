<?php
declare(strict_types=1);

namespace App\Core;

use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;
use App\Middleware\RoleMiddleware;

final class Router
{
    private array $routes = [];

    /** @param string[] $middleware e.g. ['auth', 'role:admin,finance'] */
    public function add(string $method, string $pattern, array $handler, array $middleware = [], bool $csrf = true): void
    {
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'middleware', 'csrf');
    }

    public function get(string $p, array $h, array $m = []): void
    {
        $this->add('GET', $p, $h, $m, false);
    }

    public function post(string $p, array $h, array $m = [], bool $csrf = true): void
    {
        $this->add('POST', $p, $h, $m, $csrf);
    }

    public function dispatch(Request $request): Response
    {
        $pathMatched = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path, $m)) {
                continue;
            }
            $pathMatched = true;
            if ($route['method'] !== $request->method) {
                continue;
            }
            if ($route['csrf'] && !Csrf::valid($request->post['_csrf'] ?? null)) {
                return Response::html(View::render('errors/message', ['title' => 'Session expired', 'message' => 'Your form expired. Please go back, refresh the page and try again.']), 403);
            }
            foreach ($route['middleware'] as $spec) {
                $result = $this->middleware($spec)->handle($request);
                if ($result instanceof Response) {
                    return $result;
                }
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            [$class, $method] = $route['handler'];
            try {
                return (new $class())->$method($request, ...array_values($params));
            } catch (HttpException $e) {
                $titles = [401 => 'Sign in required', 403 => 'Access denied', 404 => 'Not found', 422 => 'Cannot continue'];
                return Response::html(View::render('errors/message', ['title' => $titles[$e->status] ?? 'Error', 'message' => $e->getMessage() ?: 'This page is not available.']), $e->status);
            }
        }
        $status = $pathMatched ? 405 : 404;
        if (str_starts_with($request->path, '/api/')) {
            return Response::json(['error' => ['code' => $pathMatched ? 'method_not_allowed' : 'not_found', 'message' => $pathMatched ? 'Method not allowed.' : 'Endpoint not found.']], $status);
        }
        $title = $pathMatched ? 'Method not allowed' : 'Page not found';
        return Response::html(View::render('errors/message', ['title' => $title, 'message' => 'We could not find what you were looking for.']), $status);
    }

    private function middleware(string $spec): object
    {
        [$name, $arg] = array_pad(explode(':', $spec, 2), 2, '');
        return match ($name) {
            'auth' => new AuthMiddleware(),
            'guest' => new GuestMiddleware(),
            'role' => new RoleMiddleware(array_filter(explode(',', $arg))),
            'priv' => new \App\Middleware\PrivilegeMiddleware($arg),
            'api' => new \App\Middleware\ApiMiddleware(array_filter(explode(',', $arg))),
            default => throw new \LogicException("Unknown middleware {$spec}"),
        };
    }
}
