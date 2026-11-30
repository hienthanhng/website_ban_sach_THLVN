<?php
return [
    'name'         => 'NHÓM 4',
    'tagline'      => 'Nhà sách trực tuyến',
    // Chạy `php -S localhost:8000 -t public` -> để ''.
    // Chạy bằng XAMPP trong htdocs/bookstore -> '/bookstore/public'
    'base_url'     => '/bookstore-mvc/bookstore/public',
    'timezone'     => 'Asia/Ho_Chi_Minh',
    'debug'        => true,      // đặt false khi nộp/triển khai
    'freeship_min' => '[X]',     // ngưỡng miễn phí vận chuyển
    'per_page'     => 8,         // số sách mỗi lần hiển thị
];
