<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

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
                    Security::sendNoCacheHeaders();

                    if (empty($_SESSION['usuario']['id'])) {
                        header('Location: /login');
                        exit;
                    }

                    if (!$this->revalidarSesionActiva()) {
                        setcookie('MARTINIE_REMEMBER', '', time() - 3600, '/');
                        Security::destroySession();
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

    private function revalidarSesionActiva(): bool
    {
        $ahora = time();
        $ultimoCheck = (int)($_SESSION['last_user_check'] ?? 0);
        if (($ahora - $ultimoCheck) < 60) {
            return true;
        }

        try {
            $db   = Database::getConnection();
            $stmt = $db->prepare(
                "SELECT u.activo, u.eliminado_en, u.debe_cambiar_password, u.es_super_admin,
                        r.clave AS rol_clave, r.nombre AS rol_nombre
                 FROM usuarios u
                 INNER JOIN roles r ON r.id = u.rol_id
                 WHERE u.id = :id
                 LIMIT 1"
            );
            $stmt->execute([':id' => (int)$_SESSION['usuario']['id']]);
            $row = $stmt->fetch();

            if (!$row || (int)$row['activo'] !== 1 || $row['eliminado_en'] !== null) {
                return false;
            }

            $_SESSION['usuario']['rol_clave']             = $row['rol_clave'];
            $_SESSION['usuario']['rol_nombre']            = $row['rol_nombre'];
            $_SESSION['usuario']['es_super_admin']        = (int)($row['es_super_admin'] ?? 0) === 1;
            $_SESSION['usuario']['debe_cambiar_password'] = (int)($row['debe_cambiar_password'] ?? 0) === 1;
            $_SESSION['last_user_check'] = $ahora;
            return true;
        } catch (Throwable $e) {
            Security::logError('Router::revalidarSesionActiva', $e);
            return true;
        }
    }
}