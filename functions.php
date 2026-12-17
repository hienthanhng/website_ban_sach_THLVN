<?php
// Các hàm dùng chung. Thêm hàm mới vào cuối file này.

// 125000 -> "125.000 đ"
function dinhDangTien($so)
{
    return number_format((float)$so, 0, ',', '.') . " đ";
}

// Escape dữ liệu trước khi in ra HTML (tránh lỗi XSS)
function e($text)
{
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

// ---------- Dùng cho các trang quản trị (form POST) ----------

// Token chống CSRF: in vào mỗi form bằng hàm csrfField(), kiểm tra bằng csrfHopLe()
function csrfToken()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}
function csrfField()
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}
function csrfHopLe()
{
    return hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''));
}

// Thông báo 1 lần sau khi xử lý form (loai: 'ok' hoặc 'loi')
function datThongBao($loai, $noiDung)
{
    $_SESSION['flash'] = [$loai, $noiDung];
}
function layThongBao()
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// Quay về trang hiện tại (kiểu POST -> Redirect -> GET, tránh gửi lại form khi F5)
function quayLai($query = '')
{
    header("Location: " . strtok($_SERVER['REQUEST_URI'], '?') . ($query ? '?' . $query : ''));
    exit();
}

// Thông tin cửa hàng: dùng chung cho trang Liên hệ và footer trang chủ (sửa 1 chỗ, hiện ở cả hai nơi)
// >>> DỮ LIỆU MẪU, SỬA LẠI CHO ĐÚNG <<<
function thongTinCuaHang()
{
    return [
        'ten'    => 'Nhà sách trực tuyến - Nhóm 4',
        'diaChi' => '170 An Dương Vương, TP. Quy Nhơn, Gia Lai',
        'sdt'    => '0256 123 4567',
        'email'  => 'lienhe@nhasachqnu.vn',
        'gioLam' => 'Thứ 2 - Thứ 7: 8:00 - 21:00 · Chủ nhật: 8:00 - 17:00',
    ];
}
