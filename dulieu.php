<?php
/* ============================================================
   DỮ LIỆU MẪU (chưa nối CSDL)
   Khi nối CSDL: thay các mảng dưới đây bằng dữ liệu truy vấn từ Model.
   ============================================================ */
require_once __DIR__ . '/ham.php';

$NGUONG = 5;   // tồn kho <= 5 là "sắp hết" (nhóm có thể đổi con số này)

$sachs = [
    ['ma' => 'S001', 'ten' => 'Đắc nhân tâm',                'tacGia' => 'Dale Carnegie',              'gia' => 86000,  'ton' => 0],
    ['ma' => 'S002', 'ten' => 'Nhà giả kim',                 'tacGia' => 'Paulo Coelho',               'gia' => 79000,  'ton' => 2],
    ['ma' => 'S003', 'ten' => 'Sapiens',                     'tacGia' => 'Yuval Noah Harari',          'gia' => 189000, 'ton' => 3],
    ['ma' => 'S004', 'ten' => 'Dế mèn phiêu lưu ký',         'tacGia' => 'Tô Hoài',                    'gia' => 65000,  'ton' => 0],
    ['ma' => 'S005', 'ten' => 'Tuổi trẻ đáng giá bao nhiêu', 'tacGia' => 'Rosie Nguyễn',              'gia' => 90000,  'ton' => 24],
    ['ma' => 'S006', 'ten' => 'Cây cam ngọt của tôi',        'tacGia' => 'José Mauro de Vasconcelos',  'gia' => 108000, 'ton' => 15],
    ['ma' => 'S007', 'ten' => 'Hoàng tử bé',                 'tacGia' => 'Antoine de Saint-Exupéry',   'gia' => 55000,  'ton' => 40],
    ['ma' => 'S008', 'ten' => 'Totto-chan bên cửa sổ',       'tacGia' => 'Tetsuko Kuroyanagi',         'gia' => 82000,  'ton' => 9],
];

// trangThai: cho (chờ xử lý) | daxacnhan (đã xác nhận)
$donHangs = [
    ['ma' => 'DH1052', 'khach' => 'Trần Thị B',  'sdt' => '0901234567', 'diaChi' => '12 Lê Lợi, Quy Nhơn',          'ngay' => '03/12/2026', 'trangThai' => 'cho',
        'items' => [['ma' => 'S005', 'sl' => 2], ['ma' => 'S007', 'sl' => 1]]],
    ['ma' => 'DH1051', 'khach' => 'Lê Văn C',    'sdt' => '0912345678', 'diaChi' => '45 Trần Hưng Đạo, Phù Cát',    'ngay' => '03/12/2026', 'trangThai' => 'cho',
        'items' => [['ma' => 'S001', 'sl' => 1]]],   // sách hết hàng -> KHÔNG đủ điều kiện (để thử luồng từ chối)
    ['ma' => 'DH1049', 'khach' => 'Phạm Thị D',  'sdt' => '0933456789', 'diaChi' => '8 Nguyễn Huệ, Pleiku',         'ngay' => '02/12/2026', 'trangThai' => 'cho',
        'items' => [['ma' => 'S006', 'sl' => 2], ['ma' => 'S008', 'sl' => 3]]],
    ['ma' => 'DH1047', 'khach' => 'Võ Minh E',   'sdt' => '0944567890', 'diaChi' => '77 Hai Bà Trưng, Quy Nhơn',    'ngay' => '02/12/2026', 'trangThai' => 'daxacnhan',
        'items' => [['ma' => 'S007', 'sl' => 2]]],
    ['ma' => 'DH1046', 'khach' => 'Đặng Thu F',  'sdt' => '0955678901', 'diaChi' => '3 Phan Chu Trinh, Pleiku',     'ngay' => '02/12/2026', 'trangThai' => 'daxacnhan',
        'items' => [['ma' => 'S005', 'sl' => 1], ['ma' => 'S006', 'sl' => 1]]],
    ['ma' => 'DH1044', 'khach' => 'Bùi Quốc G',  'sdt' => '0966789012', 'diaChi' => '19 Quang Trung, Quy Nhơn',    'ngay' => '01/12/2026', 'trangThai' => 'daxacnhan',
        'items' => [['ma' => 'S008', 'sl' => 2]]],
];

$khachHangs = [
    ['ma' => 'KH01', 'ten' => 'Trần Thị B', 'sdt' => '0901234567', 'email' => 'tranthib@gmail.com', 'khoa' => false, 'lyDoKhoa' => ''],
    ['ma' => 'KH02', 'ten' => 'Lê Văn C',   'sdt' => '0912345678', 'email' => 'levanc@gmail.com',   'khoa' => false, 'lyDoKhoa' => ''],
    ['ma' => 'KH03', 'ten' => 'Phạm Thị D', 'sdt' => '0933456789', 'email' => 'phamthid@gmail.com', 'khoa' => false, 'lyDoKhoa' => ''],
    ['ma' => 'KH04', 'ten' => 'Võ Minh E',  'sdt' => '0944567890', 'email' => 'vominhe@gmail.com',  'khoa' => false, 'lyDoKhoa' => ''],
    ['ma' => 'KH05', 'ten' => 'Đặng Thu F', 'sdt' => '0955678901', 'email' => 'dangthuf@gmail.com', 'khoa' => true,  'lyDoKhoa' => 'Nghi ngờ gian lận thanh toán'],
    ['ma' => 'KH06', 'ten' => 'Bùi Quốc G', 'sdt' => '0966789012', 'email' => 'buiquocg@gmail.com', 'khoa' => false, 'lyDoKhoa' => ''],
];

$doiTras = [
    ['ma' => 'DT01', 'donHang' => 'DH1040', 'khach' => 'Trần Thị B', 'ngay' => '02/12/2026', 'sach' => 'Nhà giả kim',  'sl' => 1, 'lyDo' => 'Sách bị rách bìa',  'bangChung' => 'Ảnh chụp bìa sách bị rách (2 ảnh)'],
    ['ma' => 'DT02', 'donHang' => 'DH1038', 'khach' => 'Lê Văn C',   'ngay' => '01/12/2026', 'sach' => 'Sapiens',      'sl' => 1, 'lyDo' => 'Giao nhầm sách',    'bangChung' => 'Ảnh chụp sách nhận được và phiếu giao hàng'],
    ['ma' => 'DT03', 'donHang' => 'DH1035', 'khach' => 'Phạm Thị D', 'ngay' => '01/12/2026', 'sach' => 'Hoàng tử bé', 'sl' => 2, 'lyDo' => 'Sách thiếu trang',  'bangChung' => 'Ảnh chụp các trang bị thiếu'],
];

$hoTros = [
    ['ma' => 'HT01', 'khach' => 'Trần Thị B', 'ngay' => '03/12/2026', 'noiDung' => 'Mình cần tư vấn sách thiếu nhi cho bé 6 tuổi.'],
    ['ma' => 'HT02', 'khach' => 'Lê Văn C',   'ngay' => '03/12/2026', 'noiDung' => 'Có sách học tiếng Anh cho người mới bắt đầu không?'],
    ['ma' => 'HT03', 'khach' => 'Võ Minh E',  'ngay' => '02/12/2026', 'noiDung' => 'Shop gợi ý giúp mình vài cuốn sách kỹ năng sống.'],
    ['ma' => 'HT04', 'khach' => 'Bùi Quốc G', 'ngay' => '02/12/2026', 'noiDung' => 'Mình muốn tìm truyện tranh cho thiếu nhi, có không ạ?'],
];

// Tổng tiền của một đơn hàng
function tongDon($don, $sachs) {
    $t = 0;
    foreach ($don['items'] as $it) {
        $s = timTheoMa($sachs, $it['ma']);
        if ($s) { $t += $s['gia'] * $it['sl']; }
    }
    return $t;
}