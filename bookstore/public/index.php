<?php
/**
 * FRONT CONTROLLER - điểm vào duy nhất của website.
 * Mọi request đi qua đây: nạp thư viện -> khởi tạo session -> Router chọn Controller.
 */
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

// Tự động nạp class: App\Core\Router -> app/Core/Router.php
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require BASE_PATH . '/app/Helpers/functions.php';
require BASE_PATH . '/app/Helpers/format_money.php';

date_default_timezone_set((string) config('app.timezone', 'Asia/Ho_Chi_Minh'));

App\Core\Session::start();

$router = new App\Core\Router((string) config('app.base_url', ''));
(require BASE_PATH . '/config/routes.php')($router);
$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
