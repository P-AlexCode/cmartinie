<?php
declare(strict_types=1);

namespace App\Core;

class View
{
    public static function render(string $viewPath, array $data = [], ?string $layout = null): void
    {
        $fullViewPath = dirname(__DIR__) . '/Views/' . ltrim($viewPath, '/') . '.php';
        if (!is_file($fullViewPath)) {
            http_response_code(500);
            exit('Vista no encontrada.');
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $fullViewPath;
        $contenido = ob_get_clean();

        if ($layout !== null) {
            $layoutPath = dirname(__DIR__) . '/Views/layouts/' . $layout . '.php';
            if (is_file($layoutPath)) {
                require $layoutPath;
                return;
            }
        }

        echo $contenido;
    }
}