<?php
/**
 * Hàm dùng chung toàn dự án (nạp 1 lần trong public/index.php).
 */
declare(strict_types=1);

/** Escape khi in dữ liệu ra HTML (chống XSS). LUÔN dùng với dữ liệu động. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Đọc cấu hình: config('app.name'), config('database.host'), config('database') */
function config(string $key, mixed $default = null): mixed
{
    static $cache = [];
    [$file, $path] = array_pad(explode('.', $key, 2), 2, null);

    if (!isset($cache[$file])) {
        $f = BASE_PATH . "/config/{$file}.php";
        $cache[$file] = is_file($f) ? require $f : [];
    }

    $value = $cache[$file];
    if ($path === null) {
        return $value ?: $default;
    }
    foreach (explode('.', $path) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }
        $value = $value[$segment];
    }
    return $value;
}

/** URL đầy đủ tính cả base_url: url('dang-nhap') */
function url(string $path = ''): string
{
    $base = rtrim((string) config('app.base_url', ''), '/');
    return $base . '/' . ltrim($path, '/');
}

/** URL tới file trong public/assets: asset('css/common/reset.css') */
function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

/** Chỉ cho phép đường dẫn nội bộ khi chuyển hướng (chống open redirect). */
function safe_redirect_path(mixed $path, string $default = '/'): string
{
    if (!is_string($path) || $path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, '\\')) {
        return $default;
    }
    return $path;
}

/** Nhúng một partial: partial('partials/book-card', ['book' => $b]) */
function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require BASE_PATH . '/app/Views/' . $name . '.php';
}

/** Hiển thị trang lỗi (403, 404, 500) rồi dừng. */
function render_error(int $code, array $data = []): never
{
    http_response_code($code);
    extract($data, EXTR_SKIP);
    require BASE_PATH . "/app/Views/errors/{$code}.php";
    exit;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(mixed $token): bool
{
    return is_string($token) && hash_equals($_SESSION['_csrf'] ?? '', $token);
}
