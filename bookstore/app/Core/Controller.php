<?php
declare(strict_types=1);

namespace App\Core;

/** Lớp cha của mọi Controller: render(), redirect(), json(), abort(). */
abstract class Controller
{
    protected string $layout = 'customer_layout';

    /**
     * Hiển thị view bên trong layout.
     * $view: đường dẫn trong app/Views, không có .php (vd 'customer/home/index')
     * Biến đặc biệt cho layout: pageTitle, currentPage, showSidebar, extraCss
     */
    protected function render(string $view, array $data = [], ?string $layout = null): void
    {
        $layout ??= $this->layout;
        extract($data, EXTR_SKIP);

        ob_start();
        require BASE_PATH . '/app/Views/' . $view . '.php';
        $content = ob_get_clean();

        require BASE_PATH . '/app/Views/layouts/' . $layout . '.php';
    }

    protected function redirect(string $path): never
    {
        header('Location: ' . url($path));
        exit;
    }

    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function abort(int $code): never
    {
        render_error($code);
    }
}
