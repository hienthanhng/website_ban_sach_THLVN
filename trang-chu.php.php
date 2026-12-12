<?php
/* ============================================================
   TRANG CHỦ NHÂN VIÊN
   - Phần PHP bên dưới đang dùng DỮ LIỆU MẪU.
   - Sau này thay các mảng này bằng dữ liệu lấy từ CSDL.
   ============================================================ */

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }   // chống lỗi hiển thị / XSS
function tien($n) { return number_format($n, 0, ',', '.') . 'đ'; }              // 320000 -> 320.000đ

$nhanVien = ['ten' => 'Nguyễn Thị Tú Quyên', 'vaiTro' => 'Nhân viên', 'chuCai' => 'TQ'];

// Menu bên trái: tên nhóm => danh sách chức năng
$menu = [
    'Quản lý sách'          => ['Thêm sách mới', 'Sửa thông tin sách', 'Ẩn sách', 'Tìm sách nội bộ'],
    'Quản lý kho'           => ['Xem tồn kho', 'Lập phiếu nhập', 'Lập phiếu xuất', 'Lập phiếu kiểm kê'],
    'Quản lý đơn hàng'      => ['Xác nhận đơn hàng', 'Cập nhật trạng thái đơn hàng', 'Xem đơn hàng đã xác nhận'],
    'Chăm sóc khách hàng'   => ['Tra cứu khách hàng', 'Khóa tài khoản khách hàng', 'Xử lý đổi trả', 'Hỗ trợ và tư vấn'],
];

// 4 thẻ thống kê (màu: xanh, cam, do, luc)
$thongKe = [
    ['so' => 8, 'nhan' => 'Đơn chờ xác nhận',        'mau' => 'xanh', 'link' => 'Xem danh sách →'],
    ['so' => 5, 'nhan' => 'Sách sắp hết / hết hàng', 'mau' => 'cam',  'link' => 'Xem tồn kho →'],
    ['so' => 3, 'nhan' => 'Đổi trả chờ xử lý',       'mau' => 'do',   'link' => 'Xử lý đổi trả →'],
    ['so' => 4, 'nhan' => 'Hỗ trợ chưa phản hồi',    'mau' => 'luc',  'link' => 'Hỗ trợ và tư vấn →'],
];

$donChoXuLy = [
    ['ma' => '#DH1052', 'khach' => 'Trần Thị B',  'ngay' => '03/12/2026', 'tien' => 320000],
    ['ma' => '#DH1051', 'khach' => 'Lê Văn C',    'ngay' => '03/12/2026', 'tien' => 185000],
    ['ma' => '#DH1049', 'khach' => 'Phạm Thị D',  'ngay' => '02/12/2026', 'tien' => 540000],
    ['ma' => '#DH1047', 'khach' => 'Võ Minh E',   'ngay' => '02/12/2026', 'tien' => 96000],
    ['ma' => '#DH1046', 'khach' => 'Đặng Thu F',  'ngay' => '02/12/2026', 'tien' => 410000],
];

$canhBaoKho = [
    ['ten' => 'Đắc nhân tâm',        'sl' => 0],
    ['ten' => 'Nhà giả kim',         'sl' => 2],
    ['ten' => 'Sapiens',             'sl' => 3],
    ['ten' => 'Dế mèn phiêu lưu ký', 'sl' => 0],
];

$yeuCauMoi = [
    ['loai' => 'Đổi trả', 'tieuDe' => 'Đổi trả – #DH1040',   'moTa' => 'Sách bị rách bìa'],
    ['loai' => 'Hỗ trợ',  'tieuDe' => 'Hỗ trợ – Trần Thị B', 'moTa' => 'Tư vấn sách thiếu nhi'],
    ['loai' => 'Đổi trả', 'tieuDe' => 'Đổi trả – #DH1038',   'moTa' => 'Giao nhầm sách'],
];
$tongViec = array_sum(array_column($thongKe, 'so'));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trang chủ nhân viên - Nhà sách trực tuyến</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Noto+Serif:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="staff.css">
</head>
<body>
<div class="app">

    <!-- ========== ĐẦU TRANG ========== -->
    <header>
        <a class="logo" href="#"><b>NHÓM 4</b><small>Nhà sách trực tuyến</small></a>

        <form class="search" action="#" method="get">
            <select name="loai">
                <option>Tất cả</option><option>Sách</option><option>Đơn hàng</option><option>Khách hàng</option>
            </select>
            <input type="text" name="q" placeholder="Tìm sách theo tên, tác giả hoặc mã sách...">
            <button type="submit">Tìm</button>
        </form>

        <div class="actions">
            <button class="bell" title="Thông báo">🔔<em>3</em></button>
            <div class="user">
                <span class="avatar"><?= e($nhanVien['chuCai']) ?></span>
                <div><b><?= e($nhanVien['ten']) ?></b><small><?= e($nhanVien['vaiTro']) ?></small></div>
            </div>
            <a class="btn" href="#">Đăng xuất</a>
        </div>
    </header>

    <!-- ========== MENU BÊN TRÁI ========== -->
    <aside>
        <nav>
            <a class="active" href="#">Trang chủ</a>
            <?php foreach ($menu as $nhom => $chucNang): ?>
                <details>
                    <summary><?= e($nhom) ?></summary>
                    <div class="sub">
                        <?php foreach ($chucNang as $ten): ?>
                            <a href="#"><?= e($ten) ?></a>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
        </nav>
    </aside>

    <!-- ========== NỘI DUNG ========== -->
    <main>
        <section class="banner">
            <div>
                <h1>Xin chào, <?= e($nhanVien['ten']) ?></h1>
                <p>Hôm nay bạn có <?= $tongViec ?> việc cần xử lý.</p>
                <a class="btn" href="#">Xem đơn chờ xác nhận</a>
            </div>
            <div class="date"><small>Hôm nay</small><b><?= date('d/m/Y') ?></b></div>
        </section>

        <section class="stats">
            <?php foreach ($thongKe as $t): ?>
                <div class="stat <?= e($t['mau']) ?>">
                    <strong><?= (int)$t['so'] ?></strong>
                    <span><?= e($t['nhan']) ?></span>
                    <a href="#"><?= e($t['link']) ?></a>
                </div>
            <?php endforeach; ?>
        </section>

        <section class="card">
            <h2>Thao tác nhanh</h2>
            <div class="pills">
                <a class="pill fill" href="#">+ Thêm sách mới</a>
                <a class="pill" href="#">Lập phiếu nhập</a>
                <a class="pill" href="#">Lập phiếu xuất</a>
                <a class="pill" href="#">Lập phiếu kiểm kê</a>
            </div>
        </section>

        <section class="cols">
            <!-- Bảng đơn hàng -->
            <div class="card">
                <div class="head"><h2>Đơn hàng chờ xử lý</h2><a href="#">Xem tất cả</a></div>
                <div style="overflow-x:auto">
                    <table>
                        <thead>
                            <tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th></th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($donChoXuLy as $dh): ?>
                            <tr>
                                <td><?= e($dh['ma']) ?></td>
                                <td><?= e($dh['khach']) ?></td>
                                <td><?= e($dh['ngay']) ?></td>
                                <td class="money"><?= tien($dh['tien']) ?></td>
                                <td><span class="badge warn">Chờ xử lý</span></td>
                                <td><a href="#">Xem chi tiết</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Cột phải -->
            <div class="col">
                <div class="card">
                    <div class="head"><h2>Cảnh báo tồn kho</h2><a href="#">Xem tồn kho</a></div>
                    <ul class="list">
                        <?php foreach ($canhBaoKho as $s): ?>
                            <li>
                                <div><b><?= e($s['ten']) ?></b><small>Còn lại: <?= (int)$s['sl'] ?></small></div>
                                <?php if ($s['sl'] == 0): ?>
                                    <span class="badge danger">Hết hàng</span>
                                <?php else: ?>
                                    <span class="badge warn">Sắp hết</span>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <div class="card">
                    <div class="head"><h2>Yêu cầu mới cần xử lý</h2><a href="#">Xem tất cả</a></div>
                    <ul class="list">
                        <?php foreach ($yeuCauMoi as $y): ?>
                            <li>
                                <div><b><?= e($y['tieuDe']) ?></b><small><?= e($y['moTa']) ?></small></div>
                                <span class="badge <?= $y['loai'] === 'Đổi trả' ? 'danger' : 'ok' ?>"><?= e($y['loai']) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </section>

        <footer>© 2026 Nhà sách trực tuyến – Nhóm 4</footer>
    </main>
</div>
</body>
</html>