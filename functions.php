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
