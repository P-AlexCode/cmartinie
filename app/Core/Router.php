<?php
declare(strict_types=1);

namespace App\Core;

class Router
{
    private array $routes = [];

    public function get(string $pattern, array|callable $handler, array $roles = []): void
    {
        $this->addRoute('GET', $pattern, $handler, $roles);
    }

    public function post(string $pattern, array|callable $handler, array $roles = []): void
    {
        $this->addRoute('POST', $pattern, $handler, $roles);
    }

    private function addRoute(string $method, string $pattern, array|callable $handler, array $roles): void
    {
        $regex = preg_replace('#\{([a-zA-Z0-9_]+)\}#', '(?P<$1>[^/]+)', rtrim($pattern, '/') ?: '/');
        $this->routes[] = [
            'method'  => $method,
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
            'roles'   => $roles,
        ];
    }

    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $uri    = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $uri    = rtrim($uri, '/') ?: '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $uri, $matches)) {
                if (!empty($route['roles'])) {
                    if (empty($_SESSION['usuario'])) {
                        header('Location: /login');
                        exit;
                    }
                    if (!in_array($_SESSION['usuario']['rol_clave'], $route['roles'], true)) {
                        http_response_code(403);
                        View::render('errors/403');
                        return;
                    }

                    $rutasExentas = ['/cambiar-password-obligatorio', '/logout', '/api/preferencias/tema'];
                    if (!empty($_SESSION['usuario']['debe_cambiar_password']) && !in_array($uri, $rutasExentas, true)) {
                        header('Location: /cambiar-password-obligatorio');
                        exit;
                    }
                }

                $params  = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
                $handler = $route['handler'];

                if (is_array($handler)) {
                    [$class, $action] = $handler;
                    $presenter = new $class();
                    call_user_func_array([$presenter, $action], $params);
                } else {
                    call_user_func_array($handler, $params);
                }
                return;
            }
        }

        http_response_code(404);
        View::render('errors/404');
    }
}