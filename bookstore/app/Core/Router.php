<?php
declare(strict_types=1);

namespace App\Core;

/** Ánh xạ URL -> Controller@phươngThức. */
final class Router
{
    /** @var array<int, array{method:string, regex:string, handler:string}> */
    private array $routes = [];

    public function __construct(private string $basePath = '')
    {
    }

    public function get(string $pattern, string $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, string $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    private function add(string $method, string $pattern, string $handler): void
    {
        // '/sach/{id}' -> '#^/sach/(?P<id>[^/]+)$#'
        $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[^/]+)', $pattern) . '$#';
        $this->routes[] = ['method' => $method, 'regex' => $regex, 'handler' => $handler];
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        if ($this->basePath !== '' && str_starts_with($path, $this->basePath)) {
            $path = substr($path, strlen($this->basePath));
        }
        $path = '/' . trim($path, '/');

        try {
            foreach ($this->routes as $route) {
                if ($route['method'] === $method && preg_match($route['regex'], $path, $m)) {
                    $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                    $this->call($route['handler'], array_values($params));
                    return;
                }
            }
            render_error(404);
        } catch (\Throwable $ex) {
            error_log($ex->getMessage() . "\n" . $ex->getTraceAsString());
            render_error(500, ['message' => config('app.debug') ? $ex->getMessage() : null]);
        }
    }

    private function call(string $handler, array $params): void
    {
        [$class, $method] = explode('@', $handler);
        $fqcn = 'App\\Controllers\\' . $class;

        if (!class_exists($fqcn) || !method_exists($fqcn, $method)) {
            throw new \RuntimeException("Không tìm thấy {$handler}");
        }
        (new $fqcn())->$method(...$params);
    }
}
