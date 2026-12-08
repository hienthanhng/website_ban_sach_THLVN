<?php
/* Các hàm dùng chung cho mọi trang nhân viên */

// In ra màn hình an toàn (chống lỗi hiển thị / XSS)
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

// 320000 -> 320.000đ
function tien($n) { return number_format((int)$n, 0, ',', '.') . 'đ'; }

// Tìm 1 phần tử trong mảng theo khóa 'ma'
function timTheoMa($ds, $ma) {
    foreach ($ds as $x) { if ($x['ma'] === $ma) { return $x; } }
    return null;
}

// Trạng thái tồn kho: [màu badge, chữ]
function trangThaiKho($ton, $nguong) {
    if ($ton == 0) { return ['danger', 'Hết hàng']; }
    if ($ton <= $nguong) { return ['warn', 'Sắp hết']; }
    return ['ok', 'Còn hàng'];
}